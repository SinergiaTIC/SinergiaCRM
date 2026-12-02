<?php
/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Affero General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Affero General Public License along with
 * this program; if not, see http://www.gnu.org/licenses or write to the Free
 * Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA
 * 02110-1301 USA.
 *
 * You can contact SinergiaTIC Association at email address info@sinergiacrm.org.
 */
// Prevents directly accessing this file from a web browser
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * EmailConfirmationAction
 * Non-blocking deferred action that sends an email confirmation link using the
 * custom macro {::confirmation_url::}, marks the response as awaiting action
 * (OK_DEFERRED) while allowing downstream main-flow actions to run, and resumes
 * its configured sub-flow when the recipient visits the callback URL.
 */
class EmailConfirmationAction extends DeferredBeanActionDefinition implements IWebhookDecodable
{
    public function __construct() {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'security';
        $this->baseLabel = 'LBL_EMAIL_CONFIRMATION_ACTION';
        $this->defaultExpirationDays = '7';
    }

    /**
     * Declares who will resume this deferred process and how.
     */
    public function getResumptionContext(): DeferredResumptionContext
    {
        return DeferredResumptionContext::ORIGINAL_USER;
    }

    /**
     * Modules supported by the action
     */
    protected function getSupportedModules(): array {
        return ['Contacts', 'Users', 'Prospects', 'Leads', 'Accounts'];
    }

    /**
     * Name of the parameter that contains the data block.
     * @return string
     */
    protected function getDataBlockParameterText(): string {
        return $this->translate('RECIPIENT_BLOCK_TEXT');
    }

    /**
     * The description (help text) of the data block parameter.
     * @return string
     */
    protected function getDataBlockParameterDescription(): string {
        return $this->translate('RECIPIENT_BLOCK_DESC');
    }

    /**
     * Definition of the ADDITIONAL parameters needed for the deferred action
     */
    protected function getDeferredCustomParameters(): array
    {
        // The email template to use (required)
        $paramTemplate = new ActionParameterDefinition();
        $paramTemplate->name = 'email_template';
        $paramTemplate->text = $this->translate('TEMPLATE_TEXT');
        $paramTemplate->description = $this->translate('TEMPLATE_DESC');
        $paramTemplate->type = ActionParameterType::CRM_RECORD;
        $paramTemplate->supportedModules = ['EmailTemplates'];
        $paramTemplate->required = true;

        return [$paramTemplate];
    }


    /**
     * Executes the action, receives the loaded bean and the main data block with the form data
     *
     * @param ExecutionContext $context The global context.
     * @param FormAction $actionConfig The configuration of the action.
     * @param SugarBean $bean The bean loaded from the DB (saved data).
     * @param DataBlockResolved $block The data block (form data).
     * @return ActionResult
     */
    public function executeWithBean(ExecutionContext $context, FormAction $actionConfig, SugarBean $bean, DataBlockResolved $block): ActionResult {
        // Get additional parameters (ParameterResolver ensures they are not null because they are required)

        /** @var ?BeanReference $templateRef */
        $templateRef = $actionConfig->getResolvedParameter('email_template');
        if (empty($templateRef) || empty($templateRef->beanId)) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Email template parameter is missing.");
        }

        // Get email from Bean (with fallback to block's email1 if bean was skipped on duplicate)
        $emailAddress = trim((string)($bean->email1 ?? $block->getFieldValue('email1')?->value ?? ''));
        // Validate that the email is correct
        if (empty($emailAddress) || !filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "DataBlock '{$block->dataBlock->name}' does not have a valid 'email1' field ('{$emailAddress}').");
        }

        // 1. Prepare deferred ticket in memory (createDeferredTicket already assigns GUID + token_hash)
        $ticket = $this->createDeferredTicket(
            $context,
            $actionConfig,
            $bean,
            [
                // Custom data
                'email' => $emailAddress
            ], 
            'Email Confirmation: ' . $emailAddress, 
            (int)$this->defaultExpirationDays
        );

        // 2. Build callback URL and macro
        $confirmationUrl = $this->getAsyncCallbackUrl('email_confirmation_action', $ticket, ['redirect' => 1]);

        // Insert the confirmation URL into the email template using a custom macro
        $customVars = [ '{::confirmation_url::}' => $confirmationUrl ];

        // 3. Send email BEFORE saving the ticket to avoid orphan pending tickets on SMTP failure
        try {
            stic_AWFUtils::sendTemplateEmail($emailAddress, $templateRef->beanId, $context, $bean, $customVars);
            $this->updateEmailOptInStatus($emailAddress, 'sent', $ticket->token_hash);
        } catch (\Exception $e) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Error trying to send Email to '{$emailAddress}': " . $e->getMessage());
            try {
                $this->updateEmailOptInStatus($emailAddress, 'failed');
            } catch (\Exception $e2) {
                $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Error trying to set Opt-in as failed: " . $e2->getMessage());
            }
            return new ActionResult(ResultStatus::ERROR, $actionConfig, $e->getMessage());
        }

        // 4. Persist ticket now that the email is dispatched
        $ticket->save();

        // 5. Return OK_DEFERRED: downstream actions in Flow 0 continue, response stays 'awaiting_action'
        $actionResult = new ActionResult(ResultStatus::OK_DEFERRED, $actionConfig, "Confirmation email sent to {$emailAddress}. Awaiting confirmation.");

        $actionResult->registerActionMetadata($bean, [
            ['key' => 'email_confirmation', 'label' => $this->translate('RECIPIENT_BLOCK_TEXT'), 'value' => $emailAddress],
            ['key' => 'email_template', 'label' => $this->translate('TEMPLATE_TEXT'), 'value' => $templateRef->beanId],
        ], $block->getInstanceIndexKey());

        return $actionResult;
    }

    /**
     * Processes an incoming request (webhook) from an external service.
     * 
     * This method is only relevant for actions that expect a server callback.
     * @param ExecutionContext $context The global context.
     * @param array $requestData The data of the incoming request.
     * @return ActionResult Result of the execution of the action.
     */
    public function processWebhook(ExecutionContext $context, array $requestData): ActionResult {
        // Email confirmation received: extract the email address from the context data and update the opt-in status
        $emailAddress = trim((string)($context->deferredContext?->getCustom('email') ?? ''));
        if (empty($emailAddress)) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": AWF EmailConfirmationAction: Email address missing in Webhook request");
            return new ActionResult(ResultStatus::ERROR, null, "No valid email address found in the context data.");
        }

        try {
            $this->updateEmailOptInStatus($emailAddress, 'confirmed');
        } catch (\Exception $e) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Error trying to set Opt-in as confirmed: " . $e->getMessage());
            return new ActionResult(ResultStatus::ERROR, null, "Error confirming email: " . $e->getMessage());
        }

        return new ActionResult(ResultStatus::OK, null, "Email confirmed: {$emailAddress}");
    }

    /**
     * Updates the opt-in status of the email address in the email_addresses table.
     * Case-insensitive lookup via email_address_caps and preserves existing confirmed-opt-in on 'sent'.
     *
     * @param string $email The email address to update.
     * @param string $action The action performed ('sent', 'confirmed', 'failed').
     * @param string|null $token The confirmation token (only for 'sent' action).
     */
    private function updateEmailOptInStatus(string $email, string $action, ?string $token = null): void {
        $now = TimeDate::getInstance()->nowDb();
        $emailCaps = strtoupper(trim($email));

        /** @var EmailAddress $emailBean */
        $emailBean = BeanFactory::newBean('EmailAddresses');
        $emailBean->retrieve_by_string_fields([ 'email_address_caps' => $emailCaps, 'deleted' => 0 ]);

        if (empty($emailBean->id)) {
            // Fallback to exact email_address match
            $emailBean->retrieve_by_string_fields([ 'email_address' => trim($email), 'deleted' => 0 ]);
        }

        if (empty($emailBean->id)) {
            throw new \Exception("Email record not found for '{$email}' to update opt-in status.");
        }

        if ($action === 'sent') {
            // Protect previously confirmed GDPR opt-in: do not downgrade if already confirmed
            if ($emailBean->confirm_opt_in !== 'confirmed-opt-in') {
                $emailBean->confirm_opt_in = 'not-opt-in';
            }
            $emailBean->confirm_opt_in_sent_date = $now;
            $emailBean->confirm_opt_in_token = $token ?? '';
            
        } elseif ($action === 'confirmed') {
            $emailBean->confirm_opt_in = 'confirmed-opt-in';
            $emailBean->opt_out = 0;
            $emailBean->confirm_opt_in_date = $now;
            
        } elseif ($action === 'failed') {
            $emailBean->confirm_opt_in_fail_date = $now;
        }

        $emailBean->save();
    }

    /**
     * Indicates whether the action knows how to handle the specified Source.
     * @param string $source The source url parameter
     * @return bool indicating if the action can handle the specified source
     */
    public function handlesSource(string $source): bool 
    { 
        return $source === 'email_confirmation_action'; 
    }

    /**
     * Asks the action to extract the Token from the raw payload.
     * Returns the hash of the Deferred_Ticket.
     * @param string $source The source url parameter
     * @param array $requestData the request data received (POST or GET)
     * @param string $rawPayload the body raw payload received
     * @param array $headers the headers received
     * @return string|null the hash of the Deferred_Ticket
     */
    public function extractTokenFromEvent(string $source, array $requestData, string $rawPayload, array $headers): ?string 
    { 
        return $requestData['token'] ?? $_REQUEST['token'] ?? null;
    }

    /**
     * Handles incoming callbacks whose ticket does not exist or was deleted.
     * @param ExecutionContext $context The global context.
     * @param string $source The source url parameter
     * @param array $rawData The raw request data received (POST or GET)
     * @return ActionResult Result of the execution of the action.
     */
    public function processOrphanWebhook(ExecutionContext $context, string $source, array $rawData): ActionResult
    {
        $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": Orphan or invalid email confirmation callback received.");
        return new ActionResult(ResultStatus::ERROR, null, "Invalid or unknown email confirmation token.");
    }
}
