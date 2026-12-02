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

require_once __DIR__ . '/AbstractSignatureAction.php';
require_once 'modules/stic_Signers/Utils.php';

/**
 * SignatureEmailAction
 * Non-blocking deferred action that attaches the record to a signature process,
 * sends the signing email to the signer(s), and returns ResultStatus::OK_DEFERRED
 * so downstream actions in Flow 0 continue while the response stays 'awaiting_action'.
 */
class SignatureEmailAction extends AbstractSignatureAction
{
    public function __construct() {
        parent::__construct();
        $this->baseLabel = 'LBL_SIGNATURE_EMAIL_ACTION';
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

        $prep = $this->prepareSignatureExecution($context, $actionConfig, $bean, $block);
        if (isset($prep['error'])) {
            return $prep['error'];
        }

        /** @var stic_AWF_Deferred_Tickets $ticket */
        $ticket = $prep['ticket'];
        /** @var SugarBean $targetBean */
        $targetBean = $prep['bean'];
        /** @var SugarBean $signatureBean */
        $signatureBean = $prep['signatureBean'];
        /** @var string[] $signerIds */
        $signerIds = $prep['signerIds'];
        $emailAddress = $prep['emailAddress'];

        $sentCount = 0;
        $failCount = 0;
        $callbackUrl = $this->getAsyncCallbackUrl('signature_action', $ticket, ['redirect' => 1]);
        foreach ($signerIds as $signerId) {
            if (stic_SignersUtils::sendToSign($signerId, false, $callbackUrl)) {
                $sentCount++;
            } else {
                $failCount++;
                $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Failed to send signing email to signer {$signerId}.");
            }
        }

        if ($sentCount === 0) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, "Signature prepared for '{$signatureBean->name}', but no signing email could be sent ({$failCount} errors).");
        }

        // Persist ticket only after at least one signing email was successfully dispatched
        $ticket->save();


        // Notification of the result
        $targetLabel = trim((string)($targetBean->get_summary_text() ?: $targetBean->name ?: $emailAddress));
        $msg = "Signing email sent to {$emailAddress} ({$targetLabel}) for '{$signatureBean->name}'" . ($failCount > 0 ? " ({$failCount} errors)" : '') . ". Awaiting signature.";

        $result = new ActionResult(ResultStatus::OK_DEFERRED, $actionConfig, $msg);
        $dataToLog = [
            ['key' => 'signature_email_sent', 'label' => $this->translate('SIGNATURE_PROCESS_TEXT'), 'value' => "{$signatureBean->name} ({$emailAddress})"],
        ];
        $result->registerActionMetadata($targetBean, $dataToLog, $block->getInstanceIndexKey());

        return $result;
    }
}
