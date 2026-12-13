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

/**
 * Built-in, zero-cost email address validator.
 *
 * Pipeline per spec: syntax check (filter_var) -> IDN-to-ASCII domain ->
 * DNS MX (sorted by priority) or A fallback -> raw SMTP handshake over a
 * socket (EHLO/HELO, MAIL FROM, RCPT TO + optional catch-all probe).
 * No message is ever delivered: the session is closed right after RCPT TO.
 */
class SmtpEmailValidator implements EmailValidatorInterface
{
    private const int SMTP_PORT = 25;
    private const int SMTP_TIMEOUT_SECONDS = 5;
    private const string CATCH_ALL_PROBE_LOCAL_PART = 'nonexistent_probe_998877';

    /**
     * SMTP reply codes treated as permanent failures (address is invalid).
     */
    private const array PERMANENT_ERROR_CODES = ['550', '551', '552', '553', '554'];

    /**
     * SMTP reply codes treated as temporary failures (result unknown).
     */
    private const array TEMPORARY_ERROR_CODES = ['450', '451', '452', '421'];

    /**
     * @inheritDoc
     */
    public function validate(string $email): ValidationResult
    {
        // 1. Syntax check
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return new ValidationResult(ValidationStatus::INVALID, 'Invalid email syntax');
        }

        // 2. Extract the domain and convert it to ASCII when it is IDN
        $domain = mb_substr($email, (int) mb_strrpos($email, '@') + 1);
        $domain = $this->toAscii($domain);
        if ($domain === '') {
            return new ValidationResult(ValidationStatus::INVALID, 'Invalid email syntax');
        }

        // 3. DNS checks: MX (ordered by priority) or A record fallback
        $mxHosts = [];
        $mxWeights = [];
        $hosts = [];
        if (getmxrr($domain, $mxHosts, $mxWeights)) {
            // Sort hosts by ascending MX priority (lower weight = higher priority)
            array_multisort($mxWeights, SORT_ASC, SORT_NUMERIC, $mxHosts);
            $hosts = $mxHosts;
        } elseif (checkdnsrr($domain, 'A')) {
            // No MX record: fall back to the domain itself as SMTP host (RFC 5321)
            $hosts = [$domain];
        } else {
            return new ValidationResult(ValidationStatus::INVALID, 'No MX or A DNS records found');
        }

        // 4. SMTP handshake with the first responsive host
        $identity = EmailValidationService::getSenderIdentity();
        $heloDomain = $identity['heloDomain'] ?? '';
        $senderEmail = $identity['email'] ?? '';

        foreach ($hosts as $host) {
            $socket = @stream_socket_client(
                'tcp://' . $host . ':' . self::SMTP_PORT,
                $errno,
                $errstr,
                self::SMTP_TIMEOUT_SECONDS
            );
            if ($socket === false) {
                continue; // Try the next MX host
            }

            stream_set_timeout($socket, self::SMTP_TIMEOUT_SECONDS);

            try {
                return $this->handshake($socket, $email, $domain, $heloDomain, $senderEmail);
            } finally {
                @fwrite($socket, "QUIT\r\n");
                fclose($socket);
            }
        }

        // No host accepted the connection (firewall / port blocked): temporary failure
        return new ValidationResult(ValidationStatus::UNKNOWN, 'SMTP connection failed to all hosts: ' . $errstr);
    }

    /**
     * Runs the SMTP dialogue on an open socket and evaluates the RCPT TO reply.
     *
     * @param resource $socket
     * @param string $email Address being validated
     * @param string $domain ASCII domain of the address
     * @param string $heloDomain Domain used in EHLO/HELO
     * @param string $senderEmail Address used in MAIL FROM
     * @return ValidationResult
     */
    private function handshake($socket, string $email, string $domain, string $heloDomain, string $senderEmail): ValidationResult
    {
        // Initial greeting: expect 220
        $response = $this->readResponse($socket);
        if (!$this->startsWithCode($response, '220')) {
            return $this->unknownOrInvalid($response, 'Unexpected SMTP greeting');
        }

        // EHLO (fall back to HELO): expect 250
        $response = $this->command($socket, 'EHLO ' . $heloDomain);
        if (!$this->startsWithCode($response, '250')) {
            $response = $this->command($socket, 'HELO ' . $heloDomain);
            if (!$this->startsWithCode($response, '250')) {
                return $this->unknownOrInvalid($response, 'EHLO/HELO rejected');
            }
        }

        // MAIL FROM: expect 250
        $response = $this->command($socket, 'MAIL FROM:<' . $senderEmail . '>');
        if (!$this->startsWithCode($response, '250')) {
            return $this->unknownOrInvalid($response, 'MAIL FROM rejected');
        }

        // RCPT TO: the reply determines the validation outcome
        $response = $this->command($socket, 'RCPT TO:<' . $email . '>');
        $code = $this->extractCode($response);

        if ($code === '250' || $code === '251') {
            // Catch-all check: probe a random local part in the same session
            $probeResponse = $this->command($socket, 'RCPT TO:<' . self::CATCH_ALL_PROBE_LOCAL_PART . '@' . $domain . '>');
            $probeCode = $this->extractCode($probeResponse);

            if ($probeCode === '250' || $probeCode === '251') {
                return new ValidationResult(ValidationStatus::CATCH_ALL, 'Server accepts all addresses (Catch-all)');
            }

            return new ValidationResult(ValidationStatus::VALID, '250 Recipient OK');
        }

        if (in_array($code, self::PERMANENT_ERROR_CODES, true)) {
            return new ValidationResult(ValidationStatus::INVALID, mb_substr($response, 0, 255));
        }

        return $this->unknownOrInvalid($response, 'Recipient not confirmed');
    }

    /**
     * Sends a command and returns the (possibly multi-line) reply.
     *
     * @param resource $socket
     * @param string $command
     * @return string
     */
    private function command($socket, string $command): string
    {
        fwrite($socket, $command . "\r\n");

        return $this->readResponse($socket);
    }

    /**
     * Reads a full SMTP reply, joining multi-line responses (e.g. "250-...").
     *
     * @param resource $socket
     * @return string
     */
    private function readResponse($socket): string
    {
        $data = '';
        while (($line = fgets($socket, 1024)) !== false) {
            $data .= $line;
            // A reply ends when the 4th character is a space instead of '-'
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        return trim($data);
    }

    /**
     * Extracts the leading 3-digit SMTP code from a reply.
     *
     * @param string $response
     * @return string Empty string when no code is found
     */
    private function extractCode(string $response): string
    {
        if (preg_match('/^(\d{3})/', $response, $m) === 1) {
            return $m[1];
        }

        return '';
    }

    /**
     * Checks whether the reply starts with the given SMTP code.
     *
     * @param string $response
     * @param string $code
     * @return bool
     */
    private function startsWithCode(string $response, string $code): bool
    {
        return $this->extractCode($response) === $code;
    }

    /**
     * Maps a non-standard reply to UNKNOWN (temporary) or INVALID (permanent).
     *
     * @param string $response Raw SMTP reply (used in the log message)
     * @param string $context Description of the failing step
     * @return ValidationResult
     */
    private function unknownOrInvalid(string $response, string $context): ValidationResult
    {
        $code = $this->extractCode($response);
        $message = $context . ': ' . mb_substr($response, 0, 255);

        if (in_array($code, self::TEMPORARY_ERROR_CODES, true)) {
            return new ValidationResult(ValidationStatus::UNKNOWN, $message);
        }

        if (in_array($code, self::PERMANENT_ERROR_CODES, true)) {
            return new ValidationResult(ValidationStatus::INVALID, $message);
        }

        // Timeouts, socket errors or unexpected codes: treat as temporary failure
        return new ValidationResult(ValidationStatus::UNKNOWN, $message);
    }

    /**
     * Converts a domain to ASCII (punycode) when the INTL extension is available.
     *
     * @param string $domain
     * @return string
     */
    private function toAscii(string $domain): string
    {
        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (is_string($ascii) && $ascii !== '') {
                return $ascii;
            }
        }

        return strtolower($domain);
    }
}
