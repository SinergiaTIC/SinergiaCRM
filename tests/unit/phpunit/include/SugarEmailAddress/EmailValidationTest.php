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

namespace SuiteCRM\Tests\Unit\include\SugarEmailAddress;

use SuiteCRM\Test\SuitePHPUnitFrameworkTestCase;

require_once __DIR__ . '/../../../../../include/SugarEmailAddress/EmailValidationService.php';
require_once __DIR__ . '/../../../../../include/SugarEmailAddress/EmailValidatorInterface.php';
require_once __DIR__ . '/../../../../../include/SugarEmailAddress/SmtpEmailValidator.php';
require_once __DIR__ . '/../../../../../include/SugarEmailAddress/EmailValidatorFactory.php';

/**
 * Unit tests for the batch email validation engine.
 * These tests only cover the logic that does not require a live SMTP server
 * (syntax check, DNS absence, reply parsing and status mapping).
 *
 * @package SuiteCRM\Tests\Unit\include\SugarEmailAddress
 */
class EmailValidationTest extends SuitePHPUnitFrameworkTestCase
{
    /**
     * Invalid syntax addresses must return INVALID without any network access.
     */
    public function testValidateInvalidSyntax(): void
    {
        $validator = new \SmtpEmailValidator();

        foreach (['not-an-email', 'foo@', '@bar.com', 'a@b@c.com'] as $email) {
            $result = $validator->validate($email);
            $this->assertSame(\ValidationStatus::INVALID, $result->status, "Expected INVALID for '{$email}'");
            $this->assertSame('Invalid email syntax', $result->logMessage);
        }
    }

    /**
     * A domain without MX nor A records must return INVALID.
     */
    public function testValidateNoDnsRecords(): void
    {
        $validator = new \SmtpEmailValidator();
        $result = $validator->validate('user@example-domain-without-dns-records-2026.invalid');

        $this->assertSame(\ValidationStatus::INVALID, $result->status);
        $this->assertSame('No MX or A DNS records found', $result->logMessage);
    }

    /**
     * Multi-line SMTP replies must be parsed and joined correctly.
     */
    public function testReadResponseMultiline(): void
    {
        $validator = new \SmtpEmailValidator();
        $method = new \ReflectionMethod(\SmtpEmailValidator::class, 'readResponse');
        $method->setAccessible(true);

        $stream = fopen('php://memory', 'w+b');
        fwrite($stream, "250-PIPELINING\r\n250-SIZE 10485760\r\n250 OK\r\n");
        rewind($stream);

        $response = $method->invoke($validator, $stream);
        $this->assertSame("250-PIPELINING 250-SIZE 10485760 250 OK", str_replace("\n", ' ', str_replace("\r", '', $response)));
        fclose($stream);
    }

    /**
     * extractCode must return the leading 3-digit SMTP code.
     */
    public function testExtractCode(): void
    {
        $validator = new \SmtpEmailValidator();
        $method = new \ReflectionMethod(\SmtpEmailValidator::class, 'extractCode');
        $method->setAccessible(true);

        $this->assertSame('250', $method->invoke($validator, '250 OK'));
        $this->assertSame('550', $method->invoke($validator, '550 5.1.1 User unknown'));
        $this->assertSame('', $method->invoke($validator, 'weird reply'));
    }

    /**
     * Permanently failing codes must map to INVALID; temporary ones to UNKNOWN.
     */
    public function testStatusMapping(): void
    {
        $validator = new \SmtpEmailValidator();
        $method = new \ReflectionMethod(\SmtpEmailValidator::class, 'unknownOrInvalid');
        $method->setAccessible(true);

        $invalid = $method->invoke($validator, '550 5.1.1 User unknown', 'RCPT TO rejected');
        $this->assertSame(\ValidationStatus::INVALID, $invalid->status);
        $this->assertStringContainsString('550 5.1.1 User unknown', $invalid->logMessage);

        $unknown = $method->invoke($validator, '450 4.2.1 Greylisted, try again later', 'RCPT TO rejected');
        $this->assertSame(\ValidationStatus::UNKNOWN, $unknown->status);

        $timeout = $method->invoke($validator, '', 'Unexpected SMTP greeting');
        $this->assertSame(\ValidationStatus::UNKNOWN, $timeout->status);
    }

    /**
     * Long server replies must be truncated to 255 characters.
     */
    public function testLogMessageTruncated(): void
    {
        $validator = new \SmtpEmailValidator();
        $method = new \ReflectionMethod(\SmtpEmailValidator::class, 'unknownOrInvalid');
        $method->setAccessible(true);

        $longReply = '550 ' . str_repeat('x', 400);
        $result = $method->invoke($validator, $longReply, 'RCPT TO rejected');

        $this->assertLessThanOrEqual(255 + strlen('RCPT TO rejected: '), strlen($result->logMessage));
        $this->assertGreaterThan(255, strlen($result->logMessage)); // includes the context
    }

    /**
     * The factory must fall back to the built-in validator when the strategy
     * is unknown (the setting may not exist in a test environment).
     */
    public function testFactoryFallsBackToInternalSmtp(): void
    {
        $validator = \EmailValidatorFactory::getValidator();
        $this->assertInstanceOf(\SmtpEmailValidator::class, $validator);
        $this->assertInstanceOf(\EmailValidatorInterface::class, $validator);
    }
}
