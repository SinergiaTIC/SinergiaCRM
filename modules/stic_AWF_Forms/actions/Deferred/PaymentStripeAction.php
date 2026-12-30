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
 * Concrete payment action for Stripe (stripe). 
 * Integrates the Stripe branch from the legacy stic_Web_Forms PaymentController 
 * (signed webhook, multi-account STRIPE_ALT_* configurations).
 */
class PaymentStripeAction extends AbstractPaymentPlatformAction
{
    public static function getPlatformKey(): string { return 'stripe'; }
    public static function getPlatformName(): string { return 'Stripe'; }

    public static function getMethodPrefixes(): array { return ["stripe"]; }

    public function isImplemented(): bool { return false; }

    // ===== Configuration =====
    /** Minimum stic_Settings configuration. The required key of each production/test pair is chosen by the TEST flag. */
    protected array $requiredConfigKeys = [];
    protected array $requiredConfigKeysByTest = [
        'SECRET_KEY' => 'SECRET_KEY_TEST',
        'WEBHOOK_SECRET' => 'WEBHOOK_SECRET_TEST',
    ];

    /** @var string[] Runtime keys that are not required for availability */
    protected array $optionalConfigKeys = [];

    protected string $configType = 'STRIPE';
    protected string $configKeyPrefix = 'STRIPE';

    // ===== Payment execution =====
    protected function preparePayment(ExecutionContext $context, FormAction $actionConfig, stic_Payments $beanPayment): ActionResult {
        $config = $this->getConfigValues($this->getConfigKeys());

        // TODO: port the platform first step from the legacy PaymentController
        // Ticket pattern (the trait owns the ticket machinery — no wrapper needed):
        //   $ticket = $this->createDeferredTicket($context, $actionConfig, $beanPayment,
        //       $this->paymentTicketCustomData($beanPayment), 'AWF Payment: ' . $beanPayment->id);
        //   $ticket->external_transaction_id = <platform id>; $ticket->save();
        //   → return WAIT (put ticket_id/token_hash in the result data for performFirstStepTerminal)
        return new ActionResult(ResultStatus::ERROR, $actionConfig, 'Stripe payment integration is not implemented yet.');
    }

    public function performFirstStepTerminal(ExecutionContext $context, ActionResult $executionResult): void {
        // TODO: redirect/render the user to the platform
    }

    public function processPlatformNotification(ExecutionContext $context, ActionResult $result): ActionResult {
        // TODO: validate the platform signature and update the payment
        $result->status = ResultStatus::ERROR;
        $result->message = 'Stripe payment integration is not implemented yet.';
        return $result;
    }

    public static function extractPlatformExternalId(array $rawData, string $rawBody, array $headers): ?string {
        // TODO: extract the external transaction identifier
        return null;
    }
}
