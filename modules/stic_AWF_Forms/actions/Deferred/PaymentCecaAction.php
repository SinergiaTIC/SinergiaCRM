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

require_once __DIR__ . '/AbstractPaymentPlatformAction.php';

/**
 * Concrete payment action for CECA TPV (ceca_card). 
 * Integrates cecaPrepareFirstStep() / actionCECAResponse() from the legacy stic_Web_Forms PaymentController
 * (sha256 signature via CecaResponseCodes, payer language switch).
 */
class PaymentCecaAction extends AbstractPaymentPlatformAction
{
    public static function getPlatformKey(): string { return 'ceca'; }
    public static function getPlatformName(): string { return 'CECA'; }

    public static function getMethodPrefixes(): array { return ["ceca_card"]; }

    public function isImplemented(): bool { return false; }
    
    // ===== Configuration =====
    /** Minimum stic_Settings configuration. The required key of each production/test pair is chosen by the TEST flag. */
    protected array $requiredConfigKeys = ["MERCHANT_CODE", "ACQUIRER_BIN", "TERMINAL"];
    protected array $requiredConfigKeysByTest = [
        'PASSWORD' => 'PASSWORD_TEST',
    ];

    /** @var string[] Runtime keys that are not required for availability */
    protected array $optionalConfigKeys = ["CURRENCY"];

    protected string $configType = 'TPVCECA';
    protected string $configKeyPrefix = 'TPVCECA';

    // ===== Payment execution =====
    protected function preparePayment(ExecutionContext $context, FormAction $actionConfig, stic_Payments $beanPayment): ActionResult {
        $config = $this->getConfigValues($this->getConfigKeys());
        $config['SERVER_URL'] = 'https://pgw.ceca.es/tpvweb/tpv/compra.action';
        $config['SERVER_URL_TEST'] = 'https://tpv.ceca.es/tpvweb/tpv/compra.action';
        $config['VERSION'] = 'HMAC_SHA256_V1';
        $config['VERSION_TEST'] = 'HMAC_SHA256_V1';

        // TODO: port the platform first step from the legacy PaymentController.
        // Ticket pattern (the trait owns the ticket machinery — no wrapper needed):
        //   $ticket = $this->createDeferredTicket($context, $actionConfig, $beanPayment,
        //       $this->paymentTicketCustomData($beanPayment), 'AWF Payment: ' . $beanPayment->id);
        //   $ticket->external_transaction_id = <platform id>; $ticket->save();
        //   → return WAIT (put ticket_id/token_hash in the result data for performFirstStepTerminal)
        return new ActionResult(ResultStatus::ERROR, $actionConfig, 'CECA payment integration is not implemented yet.');
    }

    public function performFirstStepTerminal(ExecutionContext $context, ActionResult $executionResult): void {
        // TODO: Redirect/render the user to the platform
    }

    public function processPlatformNotification(ExecutionContext $context, ActionResult $result): ActionResult {
        // TODO: Validate the platform signature and update the payment
        $result->status = ResultStatus::ERROR;
        $result->message = 'CECA payment integration is not implemented yet.';
        return $result;
    }

    public static function extractPlatformExternalId(array $rawData, string $rawBody, array $headers): ?string {
        // TODO: Extract the external transaction identifier
        return null;
    }
}
