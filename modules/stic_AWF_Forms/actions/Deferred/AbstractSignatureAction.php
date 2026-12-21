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
abstract class AbstractSignatureAction extends DeferredBeanActionDefinition implements IWebhookDecodable
{
    public function __construct() {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'integration';
        $this->defaultExpirationDays = '7';
    }

    /**
     * Returns the Subflow success label
     */
    public function getFlowSuccessLabel(): string { 
        return translate('LBL_SIGNATURE_ACTION_FLOW_SUCCESS', 'stic_AWF_Forms');
    }
    

    /**
     * Returns the Subflow error label
     */
    public function getFlowErrorLabel(): string { 
        return translate('LBL_SIGNATURE_ACTION_FLOW_ERROR', 'stic_AWF_Forms');
    }

    /**
     * Declares who will resume this deferred process and how.
     */
    public function getResumptionContext(): DeferredResumptionContext {
        return DeferredResumptionContext::ORIGINAL_USER;
    }

    /**
     * Indicates whether the action knows how to handle the specified Source.
     * @param string $source The source url parameter
     * @return bool indicating if the action can handle the specified source
     */
    public function handlesSource(string $source): bool {
        return $source === 'signature_action';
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
        return $requestData['token'] ?? $_REQUEST['token'] ?? null;
    }

    /**
     * Processes an asynchronous incoming event that does not have an active session ticket (Orphan).
     * @param ExecutionContext $context Emergency context isolated
     * @param string $source The source identifier
     * @param array $rawData The request payload
     * @return ActionResult
     */
    public function processOrphanWebhook(ExecutionContext $context, string $source, array $rawData): ActionResult {
        $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": Orphan signature callback received.");
        return new ActionResult(ResultStatus::ERROR, null, "Invalid or unknown signature callback token.");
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
        return translate('LBL_SIGNATURE_ACTION_RECIPIENT_BLOCK_TEXT', 'stic_AWF_Forms');
    }

    /**
     * The description (help text) of the data block parameter.
     * @return string
     */
    protected function getDataBlockParameterDescription(): string {
        return translate('LBL_SIGNATURE_ACTION_RECIPIENT_BLOCK_DESC', 'stic_AWF_Forms');
    }

    /**
     * Definition of the ADDITIONAL parameters needed for the deferred action
     */
    protected function getDeferredCustomParameters(): array {
        $paramSignature = new ActionParameterDefinition();
        $paramSignature->name = 'signature_process';
        $paramSignature->text = translate('LBL_SIGNATURE_ACTION_SIGNATURE_PROCESS_TEXT', 'stic_AWF_Forms');
        $paramSignature->description = translate('LBL_SIGNATURE_ACTION_SIGNATURE_PROCESS_DESC', 'stic_AWF_Forms');
        $paramSignature->type = ActionParameterType::CRM_RECORD;
        $paramSignature->supportedModules = ['stic_Signatures'];
        $paramSignature->required = true;

        return [$paramSignature];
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

        require_once 'modules/stic_Signers/Utils.php';
        if (!in_array($signatureBean->status ?? '', ['open', 'permanent'], true)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature process '{$signatureBean->name}' is not open (status: {$signatureBean->status}).")];
        }
        if (stic_SignersUtils::checkExpiredStatus($signatureBean)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature process '{$signatureBean->name}' has expired.")];
        }
        if (!stic_SignersUtils::checkActivatedStatus($signatureBean)) {
            return ['error' => new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature process '{$signatureBean->name}' is not yet activated.")];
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
                                    JOIN stic_signatures_stic_signers_c rel ON rel.stic_signatures_stic_signersstic_signers_idb = s.id AND rel.deleted = 0
                                    WHERE rel.stic_signatures_stic_signersstic_signatures_ida = '{$sigIdQ}' AND s.record_id = '{$recIdQ}' AND s.deleted = 0");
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

        // Prepare Deferred Ticket with context data for the signature process
        $targetDisplay = trim((string)($bean->get_summary_text() ?: $bean->name ?: $emailAddress));
        $customData = [
            'signature_id' => $signatureRef->beanId,
            'target_id' => $bean->id,
            'target_module' => $bean->module_name,
            'email' => $emailAddress,
            'signer_ids' => array_values($signerIds),
        ];
        $ticket = $this->createDeferredTicket($context, $actionConfig, $bean, $customData, 'Signature: ' . $targetDisplay, (int)$this->defaultExpirationDays);


        return [
            'ticket' => $ticket,
            'bean' => $bean,
            'signatureBean' => $signatureBean,
            'signerIds' => $signerIds,
            'emailAddress' => $emailAddress,
        ];
    }
   
    /**
     * Processes an incoming request (webhook) from an external service.
     *
     * @param ExecutionContext $context The global context.
     * @param array $requestData The data of the incoming request.
     * @return ActionResult Result of the execution of the action.
     */
    public function processWebhook(ExecutionContext $context, array $requestData): ActionResult {
        require_once 'modules/stic_Signers/Utils.php';

        $deferredCtx = $context->deferredContext;
        if ($deferredCtx === null) {
            return new ActionResult(ResultStatus::ERROR, null, "Deferred context not found for signature resolution.");
        }

        $signatureId = (string)$deferredCtx->getCustom('signature_id', '');
        $targetId = (string)$deferredCtx->getCustom('target_id', '');
        $signerIds = (array)$deferredCtx->getCustom('signer_ids', []);

        $signatureBean = $signatureId !== '' ? BeanFactory::getBean('stic_Signatures', $signatureId) : null;
        if (!$signatureBean || empty($signatureBean->id) || !empty($signatureBean->deleted)) {
            return new ActionResult(ResultStatus::ERROR, null, "Signature process no longer exists (ID: {$signatureId}).");
        }

        $db = DBManagerFactory::getInstance();
        if (!empty($signerIds)) {
            $quotedIds = implode("','", array_map([$db, 'quote'], $signerIds));
            $sql = "SELECT status FROM stic_signers WHERE id IN ('{$quotedIds}') AND deleted = 0";
        } else {
            $sigIdQ = $db->quote($signatureId);
            $recIdQ = $db->quote($targetId);
            $sql = "SELECT s.status FROM stic_signers s
                    JOIN stic_signatures_stic_signers_c rel ON rel.stic_signatures_stic_signersstic_signers_idb = s.id AND rel.deleted = 0
                    WHERE rel.stic_signatures_stic_signersstic_signatures_ida = '{$sigIdQ}'
                      AND (s.record_id = '{$recIdQ}' OR s.parent_id = '{$recIdQ}') AND s.deleted = 0";
        }

        $res = $db->query($sql);
        $total = 0;
        $signedCount = 0;
        $pendingCount = 0;
        while ($row = $db->fetchByAssoc($res)) {
            $total++;
            $st = $row['status'] ?? '';
            if ($st === 'signed') {
                $signedCount++;
            } elseif ($st === 'pending') {
                $pendingCount++;
            }
        }

        if ($total === 0) {
            return new ActionResult(ResultStatus::ERROR, null, "No active signers found for signature '{$signatureBean->name}'.");
        }

        // on_behalf_of == '1': only one authorized representative needs to sign (others become 'unnecessary')
        $singleRepresentativeMode = ((string)($signatureBean->on_behalf_of ?? '0') === '1');
        $isComplete = $singleRepresentativeMode ? ($signedCount >= 1) : ($signedCount === $total);

        if ($isComplete) {
            return new ActionResult(ResultStatus::OK, null, "Document signed for '{$signatureBean->name}'.");
        }

        // Not complete yet: check if the signature process itself was cancelled, closed, or expired
        if (!in_array($signatureBean->status ?? '', ['open', 'permanent'], true)) {
            return new ActionResult(ResultStatus::ERROR, null, "Signature process '{$signatureBean->name}' is closed or cancelled (status: {$signatureBean->status}).");
        }

        if (stic_SignersUtils::checkExpiredStatus($signatureBean)) {
            return new ActionResult(ResultStatus::ERROR, null, "Signature process '{$signatureBean->name}' has expired.");
        }
        if (!stic_SignersUtils::checkActivatedStatus($signatureBean)) {
            return new ActionResult(ResultStatus::ERROR, null, "Signature process '{$signatureBean->name}' is not yet activated.");
        }


        if ($pendingCount === 0) {
            return new ActionResult(ResultStatus::ERROR, null, "No pending signers remain and signature requirements were not met for '{$signatureBean->name}'.");
        }

        return new ActionResult(ResultStatus::WAIT, null, "Signature is still pending.");
    }
}
