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

/**
 * Contract every email address validator must implement.
 *
 * Built-in strategy: SmtpEmailValidator (syntax + DNS + SMTP handshake).
 * External strategies: third-party / paid API validators can plug in by
 * implementing this interface and registering their class in
 * EmailValidatorFactory::STRATEGIES.
 */
interface EmailValidatorInterface
{
    /**
     * Validates one email address without sending any message.
     *
     * @param string $email The address to validate
     * @return ValidationResult The validation outcome (status + technical log message)
     */
    public function validate(string $email): ValidationResult;
}
