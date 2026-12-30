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
require_once __DIR__ . '/../Deferred/AbstractPaymentPlatformAction.php';

/**
 * Domain helper for payment platforms.
 *
 * Derives platform metadata from concrete payment actions (single source of
 * truth) to resolve method-to-platform mappings, ALT suffixes, and the
 * availability whitelist.
 *
 * Lives in actions/Utils/ so ActionDiscoveryService does not scan it.
 */
final class PaymentUtils
{
    private function __construct()
    {
        // Static-only class
    }

    /**
     * Builds the external payment platform registry by scanning `actions/Deferred/`
     * for `AbstractPaymentPlatformAction` subclasses (single source of truth).
     * Excludes offline methods (handled by SaveRecord + bean hook).
     * Memoized per request; broken action files are skipped.
     */
    public static function platforms(): array {
        static $registry = null;
        if ($registry !== null) {
            return $registry;
        }
        $registry = [];
        $actionsDir = __DIR__ . '/../Deferred';
        foreach (glob($actionsDir . '/*.php') ?: [] as $filePath) {
            $className = pathinfo($filePath, PATHINFO_FILENAME);
            try {
                if (!class_exists($className)) {
                    require_once $filePath;
                }
                if (!class_exists($className) || !is_subclass_of($className, AbstractPaymentPlatformAction::class)) {
                    continue; // the abstract base itself (not a subclass of itself), other actions, non-class files...
                }
                $registry[] = [
                    'key' => $className::getPlatformKey(),
                    'name' => $className::getPlatformName(),
                    'prefixes' => $className::getMethodPrefixes(),
                    'actionClass' => $className,
                ];
            } catch (\Throwable $t) {
                $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Skipping payment action file {$filePath}: " . $t->getMessage());
            }
        }
        return $registry;
    }

    /**
     * The platform a payment method value belongs to, or null for offline methods.
     */
    public static function platformForMethod(string $method): ?array {
        $method = (string)$method;
        foreach (self::platforms() as $platform) {
            foreach ($platform['prefixes'] as $prefix) {
                if ($method === $prefix || strpos($method, $prefix . '_') === 0) {
                    return $platform;
                }
            }
        }
        return null;
    }

    /**
     * Extracts the uppercase alternative-config suffix when a payment method
     * extends beyond its platform prefix (e.g., `card_football` -> `FOOTBALL`).
     * Used to resolve `PREFIX_ALT_{SUFFIX}_KEY` settings instead of `PREFIX_KEY`.
     */
    public static function extractMethodSuffix(string $method): ?string {
        $method = (string)$method;
        foreach (self::platforms() as $platform) {
            foreach ($platform['prefixes'] as $prefix) {
                if ($method === $prefix || strpos($method, $prefix . '_') === 0) {
                    if (strlen($method) > strlen($prefix)) {
                        $part = substr($method, strlen($prefix) + 1);
                        if ($part !== false && $part !== '') {
                            return strtoupper($part);
                        }
                    }
                    return null;
                }
            }
        }
        return null;
    }

    /**
     * Availability whitelist for payment dropdown methods (memoized per request).
     * Offline methods are always available; platform methods require `isImplemented() && isConfigured()`.
     * @return array
     */
    public static function getPaymentMethodsAvailability(): array {
        static $availability = null;
        if ($availability !== null) {
            return $availability;
        }
        global $app_list_strings;
        $result = array(
            'availableMethods' => array(),
            'unavailableMethods' => array(),
            'configuredButUnavailableMethods' => array(),
            'hasPendingIntegrations' => false,
            'hasUnconfiguredGateways' => false,
        );
        $methodsList = $app_list_strings['stic_payments_methods_list'] ?? array();
        foreach ($methodsList as $key => $label) {
            // The empty option is never selectable
            if ($key === '' || $key === null) {
                continue;
            }
            $platform = self::platformForMethod($key);
            if ($platform === null) {
                // Offline method: no platform, no action — always available
                $result['availableMethods'][] = $key;
                continue;
            }
            $actionClass = $platform['actionClass'];
            $strategy = new $actionClass();
            // Evaluate the configuration for THIS method's ALT suffix: 'card_football'
            // must be configured through TPV_ALT_FOOTBALL_* keys, not the general TPV_* ones.
            $isConfigured = $strategy->isConfigured(self::extractMethodSuffix($key));
            if (!$strategy->isImplemented()) {
                $result['unavailableMethods'][$key] = 'not_implemented';
                $result['hasPendingIntegrations'] = true;
                if ($isConfigured) {
                    $result['configuredButUnavailableMethods'][] = $key;
                }
            } elseif (!$isConfigured) {
                $result['unavailableMethods'][$key] = 'not_configured';
                $result['hasUnconfiguredGateways'] = true;
            } else {
                $result['availableMethods'][] = $key;
            }
        }
        $availability = $result;
        return $result;
    }

    /**
     * Whether an action name is one of the payment platform actions.
     */
    public static function isPaymentAction(string $actionName): bool {
        foreach (self::platforms() as $platform) {
            if ($platform['actionClass'] === $actionName) {
                return true;
            }
        }
        return false;
    }
}
