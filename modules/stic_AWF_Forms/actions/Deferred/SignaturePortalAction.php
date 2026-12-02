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

/**
 * SignaturePortalAction
 * Terminal deferred action that attaches the record to a signature process,
 * pauses the main flow (ResultStatus::WAIT), and redirects the user's browser
 * to the signature portal (entryPoint=sticSign).
 */
class SignaturePortalAction extends AbstractSignatureAction implements ITerminalAction
{
    public function __construct() {
        parent::__construct();
        $this->baseLabel = 'LBL_SIGNATURE_PORTAL_ACTION';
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
        $emailAddress = $prep['emailAddress'];

        // Persist ticket before redirecting the user to the signature portal
        $ticket->save();

        $callbackUrl = $this->getAsyncCallbackUrl('signature_action', $ticket, ['redirect' => 1]);

        global $sugar_config;
        $siteUrl = rtrim($sugar_config['site_url'] ?? '', '/');
        $redirectUrl = $siteUrl . '/index.php?entryPoint=sticSign'
            . '&signatureId=' . urlencode($signatureBean->id)
            . '&targetId=' . urlencode($targetBean->id)
            . '&returnUrl=' . urlencode($callbackUrl);

        // Notification of the result
        $targetLabel = trim((string)($targetBean->get_summary_text() ?: $targetBean->name ?: $emailAddress));
        $result = new ActionResult(ResultStatus::WAIT, $actionConfig, "Redirecting to signature portal for '{$signatureBean->name}' ({$targetLabel}).");
        $result->setData(['redirect_url' => $redirectUrl]);
        $dataToLog = [
            ['key' => 'signature_portal_redirect', 'label' => $this->translate('SIGNATURE_PROCESS_TEXT'), 'value' => "{$signatureBean->name} ({$emailAddress})"],
        ];
        $result->registerActionMetadata($targetBean, $dataToLog, $block->getInstanceIndexKey());

        return $result;
    }

    /**
     * Redirects the user to the signature portal.
     * Only called if the action returned WAIT.
     *
     * @param ExecutionContext $context Execution context of the action
     * @param ActionResult $executionResult Result of the execution of the action
     */
    public function performTerminal(ExecutionContext $context, ActionResult $executionResult): void
    {
        if (!$executionResult->isWait()) {
            return;
        }

        $data = $executionResult->getData();
        $url = $data['redirect_url'] ?? '';

        if (!empty($url)) {
            while (ob_get_level()) {
                ob_end_clean();
            }
            header("Location: " . $url);
            exit;
        }
    }
}
