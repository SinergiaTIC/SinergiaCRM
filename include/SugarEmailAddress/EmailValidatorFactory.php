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
declare(strict_types=1); // Must be the first statement in the file

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarEmailAddress/EmailValidationService.php';
require_once 'include/SugarEmailAddress/EmailValidatorInterface.php';
require_once 'include/SugarEmailAddress/SmtpEmailValidator.php';

/**
 * Resolves which email validator must be used according to the
 * "email_val_strategy" stic_Settings value (pluggable strategy pattern).
 *
 * To plug an external validator (e.g. a third-party API service), implement
 * EmailValidatorInterface in a new class and add it to the STRATEGIES map:
 * the stic_Settings value "email_val_strategy" selects it by name.
 */
class EmailValidatorFactory
{
    /**
     * Map of strategy name => validator class implementing EmailValidatorInterface.
     *
     * @var array<string, class-string<EmailValidatorInterface>>
     */
    private const array STRATEGIES = [
        'internal_smtp' => SmtpEmailValidator::class,
        // Future external-service validators register here
    ];

    /**
     * Returns the validator matching the configured strategy.
     * Falls back to the built-in validator when the setting is missing or unknown.
     *
     * @return EmailValidatorInterface
     */
    public static function getValidator(): EmailValidatorInterface
    {
        require_once 'modules/stic_Settings/Utils.php';

        $strategy = (string) stic_SettingsUtils::getSetting('email_val_strategy');

        if ($strategy !== '' && !isset(self::STRATEGIES[$strategy])) {
            $GLOBALS['log']->warn("EmailValidatorFactory: unknown validation strategy '{$strategy}'. Falling back to 'internal_smtp'.");
            $strategy = 'internal_smtp';
        }

        if ($strategy === '') {
            $strategy = 'internal_smtp';
        }

        $class = self::STRATEGIES[$strategy];

        return new $class();
    }
}
