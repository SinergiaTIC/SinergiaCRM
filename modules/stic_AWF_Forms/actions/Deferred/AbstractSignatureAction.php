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

require_once 'modules/stic_Signatures/SignatureSignersManager.php';

/**
 * AbstractSignatureAction
 * Base class for signature deferred actions (portal redirect vs email dispatch).
 * Centralizes signature process validation, signer resolution (supporting repeatable
 * and optional data blocks), signer attachment, and deferred ticket preparation.
 */
abstract class AbstractSignatureAction extends DeferredBeanActionDefinition
{
    public function __construct() {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'integration';
        $this->defaultExpirationDays = '7';
    }

    /**
     * Declares who will resume this deferred process and how.
     */
    public function getResumptionContext(): DeferredResumptionContext {
        return DeferredResumptionContext::ORIGINAL_USER;
    }

    /**
     * Modules supported by the action
     */
    protected function getSupportedModules(): array {
        return []; // All modules: the action works with any module that has signature processes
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
    protected function getDeferredCustomParameters(): array {
        $paramSignature = new ActionParameterDefinition();
        $paramSignature->name = 'signature_process';
        $paramSignature->text = $this->translate('SIGNATURE_PROCESS_TEXT');
        $paramSignature->description = $this->translate('SIGNATURE_PROCESS_DESC');
        $paramSignature->type = ActionParameterType::CRM_RECORD;
        $paramSignature->supportedModules = ['stic_Signatures'];
        $paramSignature->required = true;

        return [$paramSignature];
    }

    /**
     * Processes an incoming request (webhook) from an external service.
     * Not applicable for SignatureAction - the flow resumes via the signature portal redirect.
     *
     * @param ExecutionContext $context The global context.
     * @param array $requestData The data of the incoming request.
     * @return ActionResult Result of the execution of the action.
     */
    public function processWebhook(ExecutionContext $context, array $requestData): ActionResult {
        return new ActionResult(ResultStatus::ERROR, null, static::class ." does not support webhooks.");
    }

    /**
     * Validates the signature process, resolves the target record and signer(s)
     * in the active group instance scope, attaches signers to the signature process,
     * and prepares the Deferred Ticket in memory (WITHOUT saving it yet).
     *
     * @param ExecutionContext $context The execution context.
     * @param FormAction $actionConfig The action configuration.
     * @param SugarBean $bean The active record (bean) in the current data block scope.
     * @param DataBlockResolved $block The resolved data block for the current context.
     * @return array{
     *   error?: ActionResult,
     *   ticket?: stic_AWF_Deferred_Tickets,
     *   bean?: SugarBean,
     *   signatureBean?: SugarBean,
     *   signerIds?: string[],
     *   emailAddress?: string
     * }
     */
    protected function prepareSignatureExecution(ExecutionContext $context, FormAction $actionConfig, SugarBean $bean, DataBlockResolved $block): array {
        /** @var ?BeanReference $signatureRef */
        $signatureRef = $actionConfig->getResolvedParameter('signature_process');
        if (empty($signatureRef) || empty($signatureRef->beanId)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature process parameter is missing.")];
        }

        $signatureBean = BeanFactory::getBean('stic_Signatures', $signatureRef->beanId);
        if (!$signatureBean || empty($signatureBean->id)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature process not found (ID: {$signatureRef->beanId}).")];
        }

        // Resolve the correct bean based on the signature process's main module.
        // If the current data block's module does not match the signature's main_module,
        // look for another data block in the form with the matching module.
        if ($signatureBean->main_module !== $bean->module_name) {
            $targetModule = $signatureBean->main_module;
            foreach ($context->formConfig->data_blocks as $db) {
                if ($db->module !== $targetModule) {
                    continue;
                }
                $beanRef = $db->getReferenceForContext($context);
                if ($beanRef !== null && !empty($beanRef->beanId)) {
                    $matchedBean = BeanFactory::getBean($beanRef->moduleName, $beanRef->beanId);
                    if ($matchedBean && !empty($matchedBean->id)) {
                        $bean = $matchedBean;
                        break;
                    }
                }
            }

            if ($signatureBean->main_module !== $bean->module_name) {
                return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "The selected signature process is for module '{$signatureBean->main_module}'. No active data block of that module was found in the current scope.")];
            }
        }

        // Guard: a signature process without a "signer_path" cannot derive the signer;
        // return a clear error instead of a cryptic one.
        $signerPathFull = trim((string)($signatureBean->signer_path ?? ''));
        if ($signerPathFull === '') {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "El proceso de firma '{$signatureBean->name}' no tiene configurada la Ruta del firmante. Edite el proceso de firma e indique cómo obtener el firmante a partir del registro (p. ej., Persona vinculada al pago).")];
        }

        // Derive the signer path from the signature: "SignerModule:field_name" or just "Module"
        // (self-signer, e.g. Contacts signatures where the record itself is the signer).
        $signerModule = $signerPathFull;
        $signerField = $signerPathFull;
        if (str_contains($signerPathFull, ':')) {
            [$signerModule, $signerField] = explode(':', $signerPathFull, 2);
        }

        // For non-person source modules the signer is a linked Contact. If the bean has no
        // linked signer yet, link the Contact/User from a data block of the form.
        $selfSigner = ($signerModule === $signerField && $signerModule === $bean->module_name);
        $beanContactId = (!$selfSigner && !empty($signerField) && !empty($bean->$signerField ?? null)) ? $bean->$signerField : null;

        if (!$selfSigner && empty($beanContactId) && !empty($signerField)) {
            foreach ($context->formConfig->data_blocks as $db) {
                if ($db->module !== $signerModule) {
                    continue;
                }
                $beanRef = $db->getReferenceForContext($context);
                if ($beanRef === null || empty($beanRef->beanId)) {
                    continue;
                }
                $linkedBean = BeanFactory::getBean($beanRef->moduleName, $beanRef->beanId);
                if ($linkedBean && !empty($linkedBean->id) && !empty($linkedBean->email1 ?? null)) {
                    $bean->$signerField = $linkedBean->id;
                    if (property_exists($bean, 'fromAWF')) {
                        $bean->fromAWF = true;
                    }
                    $bean->save(false);
                    $beanContactId = $linkedBean->id;
                    break;
                }
            }
        }

        // Get signer email: from the bean itself (self-signer), from the linked signer, or
        // as a last resort from a Contact/User data block in the form.
        $emailAddress = $bean->email1 ?? null;
        if (empty($emailAddress)) {
            require_once 'modules/stic_Signatures/Utils.php';
            $signers = stic_SignaturesUtils::getSignatureSigners($signatureRef->beanId, [$bean->id]);
            if (!empty($signers)) {
                $firstSigner = reset($signers);
                $emailAddress = $firstSigner['email'] ?? null;
            }
        }
        if (empty($emailAddress)) {
            foreach ($context->formConfig->data_blocks as $db) {
                if (!in_array($db->module, ['Contacts', 'Users'], true)) {
                    continue;
                }
                $beanRef = $db->getReferenceForContext($context);
                if ($beanRef !== null && !empty($beanRef->beanId)) {
                    $linkedBean = BeanFactory::getBean($beanRef->moduleName, $beanRef->beanId);
                    if ($linkedBean && !empty($linkedBean->email1)) {
                        $emailAddress = $linkedBean->email1;
                        break;
                    }
                }
            }
        }
        if (empty($emailAddress)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Bean '{$bean->name}' does not have a valid signer email address.")];
        }

        // Prepare Deferred Ticket with context data for the signature process
        $targetDisplay = trim((string)($bean->get_summary_text() ?: $bean->name ?: $emailAddress));
        $customData = [
            'signature_id' => $signatureRef->beanId,
            'target_id' => $bean->id,
            'target_module' => $bean->module_name,
            'email' => $emailAddress,
        ];
        $ticket = $this->createDeferredTicket($context, $actionConfig, $bean, $customData, 'Signature: ' . $targetDisplay, (int)$this->defaultExpirationDays);

        // Attach signer(s) to the signature process
        $currentUserId = $context->visitorUserId ?: ($context->defaultAssignedUserId ?: ($bean->assigned_user_id ?: '1'));
        $signerResult = SignatureSignersManager::addSignersToSignature($signatureRef->beanId, $bean->module_name, [$bean->id], $currentUserId);

        // Detect the "signer already attached" case (e.g. resubmission of the form):
        // nothing added (ko>0, ok==0) but signers already exist for this
        // signature+record → it is not an error: continue with the flow.
        $alreadyAttached = false;
        $existingSignerIds = [];
        if (empty($signerResult['ok']) && !empty($signerResult['ko'])) {
            $db = DBManagerFactory::getInstance();
            $sigIdQ = $db->quote($signatureRef->beanId);
            $recIdQ = $db->quote($bean->id);
            $resCount = $db->query("SELECT s.id FROM stic_signers s
                                    JOIN stic_signatures_stic_signers_c rel
                                      ON rel.stic_signatures_stic_signersstic_signers_idb = s.id AND rel.deleted = 0
                                    WHERE rel.stic_signatures_stic_signersstic_signatures_ida = '{$sigIdQ}'
                                      AND s.record_id = '{$recIdQ}'
                                      AND s.deleted = 0");
            while ($row = $db->fetchByAssoc($resCount)) {
                $existingSignerIds[] = $row['id'];
            }
            $alreadyAttached = !empty($existingSignerIds);
            if ($alreadyAttached) {
                $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": Signer(s) already attached to signature {$signatureRef->beanId} for record {$bean->id} (" . implode(', ', $existingSignerIds) . "). Continuing.");
            }
        }

        if ((empty($signerResult['ok']) && !$alreadyAttached) || (($signerResult['ok'] ?? 0) === 0 && !$alreadyAttached)) {
            $errorMsg = !empty($signerResult['errors']) ? implode(', ', $signerResult['errors']) : 'No signer could be added (check that the record has a linked signer and the signature process is configured correctly).';
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Failed to add signer to signature {$signatureRef->beanId}: {$errorMsg}");
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Failed to add signer: {$errorMsg}")];
        }

        $signerIds = !empty($signerResult['created_signer_ids']) ? $signerResult['created_signer_ids'] : $existingSignerIds;

        return [
            'ticket' => $ticket,
            'bean' => $bean,
            'signatureBean' => $signatureBean,
            'signerIds' => $signerIds,
            'emailAddress' => $emailAddress,
        ];
    }
}
