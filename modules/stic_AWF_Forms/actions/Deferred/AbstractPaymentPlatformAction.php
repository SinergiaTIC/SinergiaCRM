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

include_once "modules/stic_AWF_Forms/actions/coreActions.php"; // AWF action framework (Deferred base, trait, contracts)
require_once "modules/stic_AWF_Forms/actions/Utils/PaymentUtils.php";
require_once "modules/stic_Payment_Commitments/stic_Payment_Commitments.php";
require_once "modules/stic_Payments/stic_Payments.php";
require_once "modules/stic_Settings/Utils.php";

/**
 * Abstract base for external-platform Payment Commitment actions.
 * Instantiated once per available method and dispatched via `payment_method`
 * (non-matching return SKIPPED); offline methods rely on SaveRecord + bean hook.
 * Provides shared config, tickets, callbacks, and templates for concrete platforms.
 */
abstract class AbstractPaymentPlatformAction extends DeferredBeanActionDefinition implements ITerminalAction, IWebhookDecodable
{
    use DeferredActionHelperTrait;

    protected ?string $suffix = null;

    protected string $configType = '';      // Ex: 'TPV', 'TPVCECA', 'STRIPE', 'PAYPAL'
    protected string $configKeyPrefix = ''; // Ex: 'TPV', 'TPVCECA', 'STRIPE', 'PAYPAL'

    protected ?array $settings = null;      // Cache with loaded configurations from DB

    /** @var string[] Config keys (without prefix) that must be present and non-empty, regardless of the TEST flag */
    protected array $requiredConfigKeys = [];

    /** @var array<string,string> Production key => test key: exactly one of the pair is required, chosen by the TEST flag */
    protected array $requiredConfigKeysByTest = [];

    /** @var string[] Config keys (without prefix) used at runtime but NOT required for availability (e.g. CURRENCY) */
    protected array $optionalConfigKeys = [];

    public function __construct() {
        $this->isActive = true;
        $this->isUserSelectable = false;
        $this->category = 'integration';
        $this->baseLabel = 'LBL_PAYMENT_ROUTER_ACTION';
    }

    // ===== Platform identity =====
    /**
     * The platform identifier used for the webhook source routing and the `platform`
     * parameter of the action instances (mirrors the strategy getSourceName()).
     */
    abstract public static function getPlatformKey(): string;

    /** The platform display name (Ex: 'RedSys'). */
    abstract public static function getPlatformName(): string;

/** The payment method prefixes this platform processes (Ex: ['card', 'bizum']). */
    abstract public static function getMethodPrefixes(): array;

    // ==== Availability =====
    /** Says if the platform integration is implemented. */
    abstract public function isImplemented(): bool;

    /** Says if the platform is configured with the required settings. */
    public function isConfigured(?string $suffix = null): bool {
        if (empty($this->requiredConfigKeys) && empty($this->requiredConfigKeysByTest)) {
            return true;
        }

        $this->setSuffix($suffix);
        $config = $this->getConfigValues($this->getConfigKeys());
        if (empty($config)) {
            // Settings of this type could not be loaded
            return false;
        }

        $isTest = !empty($config['TEST']);
        foreach ($this->requiredConfigKeys as $key) {
            if (trim((string)($config[$key] ?? '')) === '') {
                return false;
            }
        }
        foreach ($this->requiredConfigKeysByTest as $prodKey => $testKey) {
            $requiredKey = $isTest ? $testKey : $prodKey;
            if (trim((string)($config[$requiredKey] ?? '')) === '') {
                return false;
            }
        }
        return true;
    }

    /** Says if the platform is available for use. */
    public function isAvailable(): bool {
        return $this->isImplemented() && $this->isConfigured();
    }

    // ===== Configuration machinery =====
    /**
     * All config keys (TEST flag, required test/prod pairs, and optional keys).
     * Used by preparePayment(); isConfigured() validates only the required subset.
     *
     * @return string[]
     */
    protected function getConfigKeys(): array {
        return array_values(array_unique(array_merge(
            ['TEST'],
            $this->requiredConfigKeys,
            array_keys($this->requiredConfigKeysByTest),
            array_values($this->requiredConfigKeysByTest),
            $this->optionalConfigKeys
        )));
    }

    /**
    * Loads the configurations and resolves the values.
    * @param array $keys List of keys without prefix (ex: ['MERCHANT_CODE'])
    * @return array
    */
    protected function getConfigValues(array $keys): array {
        require_once "modules/stic_Settings/Utils.php";

        // Lazy load all the configuration of this type
        if ($this->settings === null) {
            $this->settings = stic_SettingsUtils::getSettingsByType($this->configType);
            if (!is_array($this->settings)) {
                $this->settings = array();
                $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": Could not load settings of type ". $this->configType);
                return [];
            }
        }

        $resolvedValues = array();
        $prefix = $this->configKeyPrefix; // Ex: 'TPV'

        foreach ($keys as $key) {
            // General Key: {PREFIX}_{KEY}  => TPV_MERCHANT_CODE
            $defaultConfigKey = $prefix . '_' . $key;
            // Initial value
            $value = isset($this->settings[$defaultConfigKey]) ? $this->settings[$defaultConfigKey] : null;

            // Key with Suffix: {PREFIX}_ALT_{SUFFIX}_{KEY} => TPV_ALT_FOOTBALL_MERCHANT_CODE
            if ($this->suffix) {
                $altConfigKey = $prefix . '_ALT_' . $this->suffix . '_' . $key;
                if (isset($this->settings[$altConfigKey]) && $this->settings[$altConfigKey] !== '') {
                    $value = $this->settings[$altConfigKey];
                }
            }
            $resolvedValues[$key] = $value;
        }

        return $resolvedValues;
    }

    // ===== Payment helpers =====
    /**
     * Builds the payment-specific custom data passed to createDeferredTicket().
     *
     * Concrete actions must set `$ticket->external_transaction_id` and call
     * `$ticket->save()` themselves (createDeferredTicket() only prepares the bean),
     * as WebhookHandler matches incoming notifications by that field.
     *
     * @return array<string, mixed>
     */
    protected function paymentTicketCustomData(stic_Payments $beanPayment): array {
        return [
            'platform' => static::getPlatformKey(),
            'payment_method' => $beanPayment->payment_method,
            'strategy_suffix' => $this->suffix,
            'payment_id' => $beanPayment->id,
        ];
    }

    /**
     * Updates the payment status and related fields, then saves the bean.
     */
    protected function updatePayment(stic_Payments $beanPayment, string $status, array $options = []): void {
        // Ensure we have the latest data to prevent overwriting concurrent updates (e.g. from another webhook)
        $beanPayment->retrieve($beanPayment->id);

        // Check if the payment is still pending and not deleted
        if ($beanPayment->status !== 'pending' || !empty($beanPayment->deleted)) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": Update skipped for payment [{$beanPayment->id}]. Status is no longer 'pending' (concurrent webhook detected).");
            return;
        }

        // Assign new values
        $beanPayment->status = $status;
        if (isset($options['authCode'])) {
            $beanPayment->banking_concept = (string)$options['authCode'];
        }
        if (isset($options['gatewayLog'])) {
            $beanPayment->gateway_log = ($beanPayment->gateway_log ?? '') . '##### ' . $options['gatewayLog'];
        }
        if (isset($options['gatewayRejectionReason'])) {
            $beanPayment->gateway_rejection_reason = $options['gatewayRejectionReason'];
        }
        if (isset($options['amount'])) {
            $beanPayment->amount = floatval($options['amount']);
        }

        // Save the updated payment bean
        $beanPayment->save();
    }

    /**
     * Disable related payment commitment by setting end_date when a recurring payment is rejected.
     * Matches stic_Web_Forms PaymentBO::disablePaymentCommitment() behavior.
     */
    protected static function disablePaymentCommitment(stic_Payments $paymentBean): void {
        require_once 'SticInclude/Utils.php';
        $PCBean = SticUtils::getRelatedBeanObject($paymentBean, 'stic_payments_stic_payment_commitments');
        if ($PCBean && $PCBean->periodicity != 'punctual') {
            $PCBean->end_date = date('Y-m-d');
            $PCBean->save(false);
            $GLOBALS['log']->debug('Line ' . __LINE__ . ': ' . __METHOD__ . ": Payment commitment [{$PCBean->id}] has been deactivated (end_date = today) because the first payment has been rejected by the gateway.");
        }
    }

    /**
     * Checks if a payment bean is already in a terminal processed state.
     * Used for idempotency: if the payment is already paid/rejected, the webhook
     * is a duplicate and should be acknowledged without re-processing.
     */
    protected static function isAlreadyProcessed(stic_Payments $paymentBean): bool {
        $terminalStatuses = ['paid', 'not_remitted', 'rejected_gateway', 'rejected_manual', 'cancelled'];
        return in_array($paymentBean->status ?? '', $terminalStatuses, true);
    }

    /**
     * Get the related Payment Commitment bean from a Payment bean.
     */
    protected static function getPaymentCommitment(stic_Payments $paymentBean) {
        require_once 'SticInclude/Utils.php';
        return SticUtils::getRelatedBeanObject($paymentBean, 'stic_payments_stic_payment_commitments');
    }

    /**
     * Renders an HTML template by substituting {VAR_NAME} placeholders.
     * Looks first in modules/stic_AWF_Forms/tpls/, then falls back to
     * modules/stic_Web_Forms/Catcher/Include/Payment/tpls/.
     */
    protected function renderTemplate(string $templateName, array $vars): string {
        $awfPath = "modules/stic_AWF_Forms/tpls/{$templateName}.html";
        $wfPath  = "modules/stic_Web_Forms/Catcher/Include/Payment/tpls/{$templateName}.html";

        $templateFile = null;
        if (file_exists($awfPath)) {
            $templateFile = $awfPath;
        } elseif (file_exists($wfPath)) {
            $templateFile = $wfPath;
        }

        if ($templateFile === null) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Template not found: {$templateName}");
            return '';
        }

        $html = file_get_contents($templateFile);
        foreach ($vars as $key => $value) {
            $html = str_replace('{' . $key . '}', (string)$value, $html);
        }
        return $html;
    }

    /** Suffix for alternative configuration keys (Ex: 'FOOTBALL' from 'card_football'). */
    public function setSuffix(?string $suffix): void {
        $this->suffix = $suffix;
    }

    // ===== Deferred action contract =====
    /**
     * Declares who will resume this deferred process and how.
     */
    public function getResumptionContext(): DeferredResumptionContext {
        return DeferredResumptionContext::SERVER_WEBHOOK;
    }

    /**
     * Modules supported by the action
     */
    protected function getSupportedModules(): array {
        return ['stic_Payment_Commitments'];
    }

    /**
     * Name of the parameter that contains the data block.
     * @return string
     */
    protected function getDataBlockParameterText(): string {
        return translate('LBL_PAYMENT_EXTERNAL_PLATFORM_ACTION_PAYMENT_COMMITMENT_TEXT', 'stic_AWF_Forms');
    }

    /**
     * The description (help text) of the data block parameter.
     * @return string
     */
    protected function getDataBlockParameterDescription(): string {
        return translate('LBL_PAYMENT_EXTERNAL_PLATFORM_ACTION_PAYMENT_COMMITMENT_DESC', 'stic_AWF_Forms');
    }

    /**
     * Definition of the ADDITIONAL parameters needed for the deferred action.
     * `platform` identifies the external platform this instance processes
     * (redsys/ceca/paypal/stripe) — set by the wizard's reconcilePaymentActions() and used
     * for instance matching. The dispatch itself is done by the payment_method condition.
     */
    protected function getDeferredCustomParameters(): array {
        $paramPlatform = new ActionParameterDefinition();
        $paramPlatform->name = 'platform';
        $paramPlatform->text = translate('LBL_PAYMENT_EXTERNAL_PLATFORM_ACTION_PARAM_PLATFORM', 'stic_AWF_Forms');
        $paramPlatform->description = translate('LBL_PAYMENT_EXTERNAL_PLATFORM_ACTION_PARAM_PLATFORM_DESC', 'stic_AWF_Forms');
        $paramPlatform->type = ActionParameterType::VALUE;
        $paramPlatform->dataType = ActionDataType::TEXT;
        $paramPlatform->required = false;
        return [$paramPlatform];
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
        // $bean is a stic_Payment_Commitments registry
        /** @var stic_Payment_Commitments $paymentCommitmentBean */
        $paymentCommitmentBean = $bean;

        // Basic validations
        // Amount
        if (!is_numeric($paymentCommitmentBean->amount) || $paymentCommitmentBean->amount <= 0) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Invalid amount in Payment Commitment (ID: {$paymentCommitmentBean->id}). Amount: {$paymentCommitmentBean->amount}");
        }
        // Payment method
        if (empty($paymentCommitmentBean->payment_method)) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Payment method is empty in Payment Commitment (ID: {$paymentCommitmentBean->id})");
        }
        // Active
        if (!$paymentCommitmentBean->active) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Inactive Payment Commitment (ID: {$paymentCommitmentBean->id})");
        }

        // The payment method must belong to an available platform (implemented + configured). 
        if (!PaymentUtils::platformForMethod($paymentCommitmentBean->payment_method)) {
            $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Payment method '{$paymentCommitmentBean->payment_method}' does not belong to a platform with payment processing. Payment aborted for Payment Commitment (ID: {$paymentCommitmentBean->id})");
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Payment method '{$paymentCommitmentBean->payment_method}' is not available. Payment aborted for Payment Commitment (ID: {$paymentCommitmentBean->id}).");
        }

        $this->setSuffix(PaymentUtils::extractMethodSuffix($paymentCommitmentBean->payment_method));

        // Availability re-check
        if (!$this->isAvailable()) {
            $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Platform '" . static::getPlatformKey() . "' (suffix: '" . ($this->suffix ?? '') . "') is not available (implemented + configured). Payment aborted for Payment Commitment (ID: {$paymentCommitmentBean->id})");
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Payment platform '" . static::getPlatformName() . "' is not available. Payment aborted for Payment Commitment (ID: {$paymentCommitmentBean->id}).");
        }

        // Get the first Payment from PaymentCommitment

        // Reload the payment commitment bean in order to properly load relationships
        $paymentCommitmentBean->retrieve($paymentCommitmentBean->id);

        // Get the generated payment
        $paymentCommitmentBean->load_relationship('stic_payments_stic_payment_commitments');
        $payments = $paymentCommitmentBean->stic_payments_stic_payment_commitments->getBeans();

        if (empty($payments) || count($payments) < 1) {
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": An error occurred while trying to get payments from Payment Commitment (ID: {$paymentCommitmentBean->id})");
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Error getting Payments from Payment Commitment (ID: {$paymentCommitmentBean->id})");
        }

        $paymentBean = null;
        foreach ($payments as $p) {
            if ($p->status == 'pending' || $p->status == 'not_remitted') {
                $paymentBean = $p;
                break;
            }
        }
        if (!$paymentBean) {
            $paymentBean = reset($payments);
        }

        $paymentMethod = $paymentCommitmentBean->payment_method;
        if (PaymentUtils::platformForMethod($paymentMethod)) {
            $paymentBean->status = 'pending';
            $paymentBean->save();
        }

        // Reload the object since otherwise will not have reported the id (mysteries of sugar)
        $paymentBean = $paymentBean->retrieve($paymentBean->id);

        // Execute platform preparation (the concrete action's first step: build the
        // request/redirect and create the deferred ticket via the shared helpers)
        $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Payment preparation started for platform '" . static::getPlatformKey() . "'. Payment ID: {$paymentBean->id}, Amount: {$paymentBean->amount}");

        try {
            $actionResult = $this->preparePayment($context, $actionConfig, $paymentBean);
            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Payment preparation unrolled with status '" . $actionResult->status->value . "' for Payment ID: {$paymentBean->id}");
        } catch (\Throwable $t) {
            $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Payment infrastructure collapsed during platform preparation. Error: " . $t->getMessage());
            $actionResult = new ActionResult(ResultStatus::ERROR, $actionConfig, $t->getMessage());
        }

        if ($actionResult->isWait() || $actionResult->isOk()) {
            $actionResult->setData(array_merge($actionResult->getData(), [
                'payment_id' => $paymentBean->id,
                'payment_amount' => $paymentBean->amount,
                'strategy_suffix' => $this->suffix,
            ]));
        }

        // If the preparation returns OK immediately, execute the Deferred OK flow right away
        // for symmetry so confirmation emails etc. are sent.
        if ($actionResult->isOk()) {
            $okResult = $this->executeDeferredOkFlow($context, $actionConfig);

            // Delegate the configured _ok terminal to reuse the gateway confirmation page.
            // Only explicit OK results from a terminal executor qualify (excludes WAIT/ERROR/SKIPPED);
            // executed later by performTerminal() on the front-channel only.
            if ($okResult !== null) {
                $okAction = $okResult->getAction();
                if ($okAction instanceof ITerminalAction && $okResult->isOk()) {
                    $actionResult->setData(array_merge($actionResult->getData(), array(
                        'delegated_ok_terminal' => $okResult,
                    )));
                }
            }
        }

        return $actionResult;
    }

    /**
     * Indicates whether the action knows how to handle the specified Source.
     * @param string $source The source url parameter
     * @return bool indicating if the action can handle the specified source
     */
    public function handlesSource(string $source): bool {
        return static::getPlatformKey() === $source;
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
    public function extractTokenFromEvent(string $source, array $requestData, string $rawPayload, array $headers): ?string {
        // Delegated to the concrete action of the platform
        return static::extractPlatformExternalId($requestData, $rawPayload, $headers);
    }

    /**
     * Executes the success flow configured on the action (used when a payment resolves OK immediately).
     * Falls back to the error flow if the success flow fails.
     *
     * Returns the inner flow's last ActionResult so the caller (only the synchronous payment path) 
     * can delegate the rendering of a configured _ok terminal to performTerminal(). 
     * This method NEVER performs terminals itself: performTerminal() may exit
     * the request and this flow is also reachable from the webhook fallback path.
     *
     * @param ExecutionContext $context Execution context
     * @param ?FormAction $actionConfig Action configuration containing flow_success_id / flow_error_id
     * @return ?ActionResult The last result of the success flow, or null when no success flow is configured
     */
    private function executeDeferredOkFlow(ExecutionContext $context, ?FormAction $actionConfig = null): ?ActionResult {
        $successFlowId = null;
        $successFlow = null;
        $errorFlowId = null;
        $errorFlow = null;

        if ($actionConfig !== null) {
            $successFlowId = $actionConfig->flow_success_id ?? null;
            $errorFlowId = $actionConfig->flow_error_id ?? null;
        } elseif ($context->deferredContext !== null) {
            $successFlowId = $context->deferredContext->flowSuccessId ?? null;
            $errorFlowId = $context->deferredContext->flowErrorId ?? null;
        }

        if ($successFlowId !== null && $successFlowId !== '') {
            $successFlow = $context->formConfig->flows[$successFlowId] ?? null;
        }
        if ($errorFlowId !== null && $errorFlowId !== '') {
            $errorFlow = $context->formConfig->flows[$errorFlowId] ?? null;
        }

        if ($successFlow === null) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: No success flow configured (flow_success_id={$successFlowId}). Skipping deferred OK flow.");
            return null;
        }

        $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AbstractPaymentPlatformAction: Executing Deferred OK flow (ID={$successFlowId}).");

        $executor = new ServerActionFlowExecutor($context);
        return $executor->executeFlow($successFlow, $errorFlow);
    }

    /**
     * Called only if execute() was successful.
     * This is where the 'exit', 'header' or HTML is rendered, losing control of execution.
     *
     * When the payment finished with OK, the terminal configured in the _ok
     * sub-flow is delegated here so the configured confirmation page (redirect / summary)
     * renders exactly once, after all ResponseHandler bookkeeping. The delegated terminals end
     * the request (exit). With no delegated terminal the no-op is kept and ResponseHandler
     * renders its generic page. Delegation is safe because performTerminal() is only invoked
     * front-channel by the flow caller (webhook/CLI paths skip it).
     *
     * @param ExecutionContext $context Execution context of the action
     * @param ActionResult Result of the execution of the action (last ActionResult)
     */
    public function performTerminal(ExecutionContext $context, ActionResult $executionResult): void {
        // Delegate the _ok terminal configured for the payment (OK result)
        if ($executionResult->isOk()) {
            $delegated = $executionResult->getData()['delegated_ok_terminal'] ?? null;
            if ($delegated instanceof ActionResult) {
                $delegatedAction = $delegated->getAction();
                if ($delegatedAction instanceof ITerminalAction) {
                    $delegatedAction->performTerminal($context, $delegated);
                    return;
                }
            }
            // No delegated terminal: keep the no-op so ResponseHandler renders the generic page
            return;
        }

        // If the action is not in Wait state: do not redirect
        if (!$executionResult->isWait()) return;

        // Perform the platform's first step terminal (the redirect/render to the gateway)
        $this->performFirstStepTerminal($context, $executionResult);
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
        $savedData = $context->deferredContext ? $context->deferredContext->toArray() : [];

        try {
            // Restore the ALT configuration suffix from the ticket data: the
            // WebhookHandler creates a NEW instance of this action, so the notification
            // processing would otherwise validate the signature against the general
            // PREFIX_* keys instead of the method's PREFIX_ALT_{SUFFIX}_* ones.
            $suffix = $savedData['strategy_suffix'] ?? null;
            if (($suffix === null || $suffix === '') && !empty($savedData['payment_method'])) {
                $suffix = PaymentUtils::extractMethodSuffix((string)$savedData['payment_method']);
            }
            $this->setSuffix($suffix ?: null);

            $result = new ActionResult(ResultStatus::WAIT, null, '');
            $result->setData($savedData);
            $resolveResult = $this->processPlatformNotification($context, $result);

            if ($resolveResult->isOk()) {
                $this->enqueueDeferredFlow($context, true);
            } elseif ($resolveResult->isError()) {
                $this->enqueueDeferredFlow($context, false);
            }

            return $resolveResult;
        } catch (Exception $e) {
            return new ActionResult(ResultStatus::ERROR, null, "Error processing webhook response: " . $e->getMessage());
        }
    }

    /**
    * Receives the call for orphan events (without a transactional ticket in the CRM, such as recurrences).
    * Delegates to the concrete platform notification processing.
    */
    public function processOrphanWebhook(ExecutionContext $context, string $source, array $rawData): ActionResult {
        try {
            if (static::getPlatformKey() !== $source) {
                return new ActionResult(ResultStatus::ERROR, null, "Unknown platform source identifier '{$source}'");
            }

            // Launch the platform notification processing
            return $this->processPlatformNotification($context, new ActionResult(ResultStatus::WAIT, null, ''));
        } catch (\Exception $e) {
            return new ActionResult(ResultStatus::ERROR, null, "AbstractPaymentPlatformAction orphan execution failed: " . $e->getMessage());
        }
    }

    /**
     * Enqueues the deferred flow for async execution via SuiteCRM job queue.
     * This ensures the webhook returns HTTP 200 immediately without waiting
     * for the flow (emails, PDFs, etc.) to complete, preventing gateway timeouts.
     *
     * @param ExecutionContext $context The execution context
     * @param bool $isSuccess Whether to run the success or error flow
     */
    private function enqueueDeferredFlow(ExecutionContext $context, bool $isSuccess): void {
        $ticketId = $context->deferredContext ? $context->deferredContext->ticketId : null;

        if (empty($ticketId)) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": No ticket_id in context data. Falling back to synchronous flow execution.");
            if ($isSuccess) {
                $this->executeDeferredOkFlow($context);
            }
            return;
        }

        try {
            require_once 'include/SugarQueue/SugarJobQueue.php';
            $job = BeanFactory::newBean('SchedulersJobs');
            $job->name = 'AWF Deferred Flow - Ticket ' . $ticketId;
            $job->target = 'sticAWFResumeDeferredFlow';
            $job->data = json_encode([
                'ticket_id' => $ticketId,
                'is_success' => $isSuccess,
            ]);
            $job->assigned_user_id = $GLOBALS['current_user']->id ?? '1';

            $queue = new SugarJobQueue();
            $jobId = $queue->submitJob($job);

            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": Enqueued deferred flow Job ID={$jobId} for ticket {$ticketId} (success=" . ($isSuccess ? 'true' : 'false') . ")");
        } catch (Exception $e) {
            $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": Failed to enqueue deferred flow for ticket {$ticketId}. Falling back to sync: " . $e->getMessage());
            if ($isSuccess) {
                $this->executeDeferredOkFlow($context);
            }
        }
    }

    // ===== The per-integration hooks (the concrete actions implement these) =====

    /**
     * Prepares the payment for this platform: builds the request/redirect, creates the
     * deferred ticket via the trait's createDeferredTicket() (+ paymentTicketCustomData(),
     * external_transaction_id, save) and returns WAIT (the platform will confirm via
     * webhook) or OK (resolved immediately).
     */
    abstract protected function preparePayment(ExecutionContext $context, FormAction $actionConfig, stic_Payments $beanPayment): ActionResult;

    /**
     * Renders/redirects the user to the platform after a WAIT preparation
     * (called by performTerminal() for the flow's last WAIT result).
     */
    abstract public function performFirstStepTerminal(ExecutionContext $context, ActionResult $executionResult): void;

    /**
     * Processes the platform's webhook notification (validates the signature, updates the
     * payment status and returns OK/ERROR so the deferred flows resume).
     */
    abstract public function processPlatformNotification(ExecutionContext $context, ActionResult $result): ActionResult;

    /**
     * Extracts the external transaction ID from the raw webhook request data
     * (used by the WebhookHandler to find the deferred ticket).
     */
    abstract public static function extractPlatformExternalId(array $rawData, string $rawBody, array $headers): ?string;
}
