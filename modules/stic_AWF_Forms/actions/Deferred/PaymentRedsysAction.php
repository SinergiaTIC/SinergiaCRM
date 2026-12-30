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
 * Concrete payment action for RedSys TPV (card and Bizum). 
 * Integrates redsysPrepareFirstStep() / actionTPVResponse() from the legacy stic_Web_Forms PaymentController 
 * (HMAC signature via ApiRedsys, Ds_MerchantParameters, Bizum variant, COF recurring).
 */
class PaymentRedsysAction extends AbstractPaymentPlatformAction
{
    public static function getPlatformKey(): string { return 'redsys'; }
    public static function getPlatformName(): string { return 'RedSys'; }

    public static function getMethodPrefixes(): array { return ["card", "bizum"]; }

    public function isImplemented(): bool { return false; }

    // ===== Configuration =====
    /** Minimum stic_Settings configuration. The required key of each production/test pair is chosen by the TEST flag. */
    protected array $requiredConfigKeys = ["MERCHANT_CODE", "TERMINAL"];
    protected array $requiredConfigKeysByTest = [
        'PASSWORD' => 'PASSWORD_TEST',
    ];

    /** @var string[] Runtime keys that are not required for availability */
    protected array $optionalConfigKeys = ["CURRENCY", "MERCHANT_NAME"];

    protected string $configType = 'TPV';
    protected string $configKeyPrefix = 'TPV';

    // ===== Payment execution =====
    protected function preparePayment(ExecutionContext $context, FormAction $actionConfig, stic_Payments $beanPayment): ActionResult {
        $config = $this->getConfigValues($this->getConfigKeys());
        $config['SERVER_URL'] = 'https://sis.redsys.es/sis/realizarPago';
        $config['SERVER_URL_TEST'] = 'https://sis-t.redsys.es:25443/sis/realizarPago';
        $config['VERSION'] = 'HMAC_SHA256_V1';
        $config['VERSION_TEST'] = 'HMAC_SHA256_V1';

        // TODO: port the platform first step from the legacy PaymentController
        // Ticket pattern (the trait owns the ticket machinery — no wrapper needed):
        //   $ticket = $this->createDeferredTicket($context, $actionConfig, $beanPayment,
        //       $this->paymentTicketCustomData($beanPayment), 'AWF Payment: ' . $beanPayment->id);
        //   $ticket->external_transaction_id = <platform id>; $ticket->save();
        //   → return WAIT (put ticket_id/token_hash in the result data for performFirstStepTerminal)
        return new ActionResult(ResultStatus::ERROR, $actionConfig, 'RedSys payment integration is not implemented yet.');
    }

    public function performFirstStepTerminal(ExecutionContext $context, ActionResult $executionResult): void {
        // TODO: redirect/render the user to the platform
    }

    public function processPlatformNotification(ExecutionContext $context, ActionResult $result): ActionResult {
        // TODO: validate the platform signature and update the payment
        $result->status = ResultStatus::ERROR;
        $result->message = 'RedSys payment integration is not implemented yet.';
        return $result;
    }

    public static function extractPlatformExternalId(array $rawData, string $rawBody, array $headers): ?string {
        // TODO: extract the external transaction identifier
        return null;
    }
}
