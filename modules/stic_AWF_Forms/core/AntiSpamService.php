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

/**
 * Service class responsible for evaluating AWF submissions to detect SPAM.
 * Implements a multi-layered defense: Dynamic Honeypot, Secure TimeTrap (HMAC), and Header Heuristics.
 * Maintains backward compatibility (Legacy Mode) for V1 forms.
 */
class AntiSpamService
{
    /**
     * Main entry point to evaluate if a request is SPAM.
     * @param array $postData The $_POST data from the form submission
     * @param array $serverData The $_SERVER data from the request
     * @return AntiSpamResult The result of the SPAM evaluation, including flags and messages
     */
    public function checkRequest(array $postData, array $serverData, ?string $formId = null): AntiSpamResult {
        $result = new AntiSpamResult();

        // 1. Evaluate Request Integrity (Heuristics)
        if ($this->checkRequestIntegrity($serverData)) {
            $result->isSpam = true;
            $result->reason = 'useragent';
            $result->userDescription = translate('LBL_RESPONSE_USERAGENT_SPAM', 'stic_AWF_Responses');
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Spam detected by Request Integrity (Headers) check");
            return $result;
        }

        // 2. Evaluate Honeypot (V1 & V2)
        if ($this->checkHoneypot($postData)) {
            $result->isSpam = true;
            $result->reason = 'honeypot';
            $result->userDescription = translate('LBL_RESPONSE_HONEYPOT_SPAM', 'stic_AWF_Responses');
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Spam detected by Honeypot protection");
            return $result;
        }

        // 3. Evaluate TimeTrap (V1 & V2) with microtime
        $timeTrapResult = $this->checkTimeTrap($postData, $formId);
        if ($timeTrapResult['isSpam']) {
            $result->isSpam = true;
            $result->reason = $timeTrapResult['reason'];
            // Distinct message per cause: too fast, expired security context or invalid signature
            if ($timeTrapResult['reason'] === 'expired') {
                $result->userDescription = translate('LBL_RESPONSE_TIMETRAP_EXPIRED', 'stic_AWF_Responses') . " ({$timeTrapResult['duration']}s)";
                $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Spam detected by TimeTrap protection (expired security context). Duration: {$timeTrapResult['duration']}s");
            } elseif ($timeTrapResult['reason'] === 'invalid') {
                $result->userDescription = translate('LBL_RESPONSE_TOKEN_INVALID', 'stic_AWF_Responses');
                $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Spam detected by TimeTrap protection (invalid security token)");
            } else {
                $result->userDescription = translate('LBL_RESPONSE_TIMETRAP_SPAM', 'stic_AWF_Responses') . " ({$timeTrapResult['duration']}s)";
                $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Spam detected by TimeTrap protection (too fast). Duration: {$timeTrapResult['duration']}s");
            }
            return $result;
        }

        return $result;
    }

    /**
     * Checks for the presence of honeypot fields and whether they are filled.
     * Supports both V1 (fixed field) and V2 (dynamic fields with prefix) honeypot implementations.
     * @param array $postData The $_POST data from the form submission
     * @return bool True if the honeypot check indicates SPAM, false otherwise
     */
    private function checkHoneypot(array $postData): bool {
        // V1 Legacy check
        if (array_key_exists('awf_honey_pot', $postData)) {
            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Fixed Honeypot field found: 'awf_honey_pot'");

            if (!empty($postData['awf_honey_pot'])) {
                $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Fixed Honeypot field is not empty: 'awf_honey_pot'");
                return true;
            }
        }

        // V2 Dynamic check (Iterate looking for the semantic bait prefix)
        foreach ($postData as $key => $value) {
            if (strpos($key, 'awf_website_url_') === 0) {
                $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Dynamic Honeypot field found: '{$key}'");

                if ($value !== '') {
                    $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Dynamic Honeypot field is not empty: '{$key}'");
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Checks the TimeTrap fields to determine if the submission was too fast (indicative of bots) or too old (possible replay attack).
     * Supports both V1 (legacy timestamp) and V2 (HMAC-secured timestamp) implementations, using microtime for better precision.
     * @param array $postData The $_POST data from the form submission
     * @param ?string $formId The id of the form the submission belongs to (used to verify form-bound security tokens)
     * @return array An associative array with 'isSpam' (bool), 'duration' (float) and 'reason' (string) indicating the result of the TimeTrap check, the duration in seconds and the cause ('fast' | 'expired' | 'invalid')
     */
    private function checkTimeTrap(array $postData, ?string $formId = null): array {
        // We capture as string to prevent float precision drift during HMAC hashing
        $submissionTsStr = isset($postData['awf_submission_ts']) ? (string)$postData['awf_submission_ts'] : '0';
        $submissionToken = isset($postData['awf_submission_token']) ? $postData['awf_submission_token'] : null;
        
        $submissionFloat = (float)$submissionTsStr;
        $currentTs = microtime(true);
        $duration = round($currentTs - $submissionFloat, 2);

        $result = ['isSpam' => false, 'duration' => $duration, 'reason' => ''];

        // Ensure fallback for $duration if submission is literally 0
        if ($submissionFloat === 0.0) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Submission timestamp is zero, treating as potential manipulation.");

            $result['isSpam'] = true;
            $result['reason'] = 'invalid';
            return $result;
        }

        // V1: Legacy mode without token
        if ($submissionToken === null) {
            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Legacy TimeTrap check. Duration: {$duration}s");

            // Allow negative duration (unsynced client clocks) but catch 0 to 1.99s
            if ($duration >= 0.0 && $duration < 2.0) {
                $result['isSpam'] = true;
                $result['reason'] = 'fast';
                return $result;
            }

            return $result;
        }

        // V2/V3: Secure Mode with HMAC. Verify the token against the submitted form id.
        $tokenFormat = self::verifyTimeTrapContext((string)$formId, $submissionTsStr, (string)$submissionToken);

        // Manipulated or non-matching signature
        if ($tokenFormat === false) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: HMAC token manipulation detected.");
            $result['isSpam'] = true;
            $result['reason'] = 'invalid';
            return $result;
        }

        $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Secure TimeTrap check ({$tokenFormat} token). Duration: {$duration}s");

        // Block if faster than 2 seconds or older than 48 hours (172800s TTL)
        if ($duration < self::TIMETRAP_MIN_SECONDS) {
            $result['isSpam'] = true;
            $result['reason'] = 'fast';
            return $result;
        }

        if ($duration > self::TIMETRAP_MAX_SECONDS) {
            if ($tokenFormat === 'v3') {
                // Form-bound context: the snippet refreshes it via the checkStatus entry point on every
                // page load, so the age of the timestamp is absolute. No client-side decision is involved.
                $result['isSpam'] = true;
                $result['reason'] = 'expired';
                return $result;
            }

            // Legacy ts-only tokens (snippets copied before the form-bound format) carry a FROZEN render
            // timestamp: they cannot be refreshed, so the TTL only applies to forms hosted in the CRM.
            // Transitional behavior kept from the #1365 mitigation; awf_form_url is client-controlled.
            global $sugar_config;
            $siteHost = parse_url($sugar_config['site_url'] ?? '', PHP_URL_HOST);
            $formUrl = (string)($postData['awf_form_url'] ?? '');
            $formHost = $formUrl !== '' ? parse_url($formUrl, PHP_URL_HOST) : null;
            $hostedInCrm = !empty($siteHost) && !empty($formHost) && strcasecmp($siteHost, $formHost) === 0;

            if ($hostedInCrm) {
                $result['isSpam'] = true;
                $result['reason'] = 'expired';
                return $result;
            }

            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Legacy (ts-only) TimeTrap token accepted without TTL for an external origin. Transitional behavior: ask the site owner to re-copy the form HTML snippet to upgrade its security context.");
        }

        return $result;
    }

    /**
     * Minimum elapsed seconds for a submission to be considered human (TimeTrap lower bound).
     */
    public const TIMETRAP_MIN_SECONDS = 2.0;

    /**
     * Maximum age in seconds of a signed TimeTrap context (48 hours). Contexts older than this are expired.
     */
    public const TIMETRAP_MAX_SECONDS = 172800.0;

    /**
     * Prefix that namespaces and version-stamps the form-bound TimeTrap HMAC message.
     */
    private const TIMETRAP_HMAC_PREFIX = 'awf-timetrap|';

    /**
     * Mints a fresh, signed TimeTrap context bound to the given form.
     * Single source of truth for the token format (also used by the HTML generator and the checkStatus entry point).
     * @param string $formId The id of the form the context belongs to
     * @return array{ts: string, token: string} The server timestamp (as string, full microtime precision) and its HMAC signature
     */
    public static function mintTimeTrapContext(string $formId): array {
        // Convert to string to ensure the full precision of microtime is preserved for the HMAC signature
        $ts = (string)microtime(true);
        return ['ts' => $ts, 'token' => self::timeTrapHmac(self::TIMETRAP_HMAC_PREFIX . $formId . '|' . $ts)];
    }

    /**
     * Verifies a submitted TimeTrap context against the submitted form id.
     * @param string $formId The id of the form the submission belongs to (fail-closed: an unknown id never validates a form-bound token)
     * @param string $ts The submitted timestamp, exactly as received (string to avoid float precision drift)
     * @param string $token The submitted HMAC token
     * @return string|false 'v3' for the current form-bound format, 'legacy' for the old ts-only format (transitional), or false when the signature is invalid
     */
    public static function verifyTimeTrapContext(string $formId, string $ts, string $token): string|false {
        // Current format: the signature covers the context prefix, the form id and the timestamp
        if (hash_equals(self::timeTrapHmac(self::TIMETRAP_HMAC_PREFIX . $formId . '|' . $ts), $token)) {
            return 'v3';
        }

        // Transitional format (ts-only, used until the form-bound tokens roll out)
        if (hash_equals(self::timeTrapHmac($ts), $token)) {
            return 'legacy';
        }

        return false;
    }

    /**
     * Computes the TimeTrap HMAC signature for a given message with the instance secret key.
     * @param string $message The exact string being signed
     * @return string The HMAC-SHA256 signature
     */
    private static function timeTrapHmac(string $message): string {
        global $sugar_config;
        $secretKey = $sugar_config['unique_key'] ?? 'default_fallback_key';
        return hash_hmac('sha256', $message, $secretKey);
    }

    /**
     * Evaluates the request headers for common SPAM indicators, such as suspicious User-Agent strings or missing headers.
     * This is a heuristic check and can produce false positives, but helps catch basic bots that don't mimic real browsers.
     * @param array $serverData The $_SERVER data from the request
     * @return bool True if the header analysis indicates SPAM, false otherwise
     */
    private function checkRequestIntegrity(array $serverData): bool {
        $userAgent = $serverData['HTTP_USER_AGENT'] ?? '';

        if ($this->isBotUserAgent($userAgent)) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Suspicious User-Agent detected: '{$userAgent}'");
            return true;
        }

        $acceptLanguage = $serverData['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if (empty($acceptLanguage)) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Missing Accept-Language header. User-Agent: '{$userAgent}'");
            return true;
        }

        $acceptEncoding = $serverData['HTTP_ACCEPT_ENCODING'] ?? '';
        if (empty($acceptEncoding)) {
            $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": AntiSpamService: Missing Accept-Encoding header. User-Agent: '{$userAgent}'");
            return true;
        }

        return false;
    }

    /**
     * Determines if the User Agent string belongs to a bot or script. This is used for spam detection and to apply different duplicate detection rules.
     * The function checks if the User Agent is empty (which is suspicious) 
     *  or if it contains known signatures of programming tools and libraries commonly used for making HTTP requests (like curl, wget, python, java, etc.).
     * If any of these conditions are met, it returns true, indicating that the User Agent is likely a bot. 
     * Otherwise, it returns false, indicating that it is likely a human user.
     * @param string $userAgent The User Agent string from the request headers
     * @return bool True if the User Agent is identified as a bot, false otherwise
     */
    private function isBotUserAgent(string $userAgent): bool {
        // If it's empty, it's suspicious (all browsers send something)
        if (empty($userAgent)) {
            return true; 
        }

        // Blacklist of programming tools that are NOT browsers
        // If the User Agent contains any of these words, it is a script.
        $botSignatures = [
            'curl',          // Linux command tool
            'wget',          // Download tool
            'python',        // Requests/Ulllib library
            'java/',         // Java HTTP Client
            'libwww',        // Perl library
            'httpclient',    // Generic Apache/Java
            'php/',          // PHP scripts (file_get_contents)
            'postman',       // API testing tool
            'insomnia',      // API testing tool
            'node-fetch',    // NodeJS
            'axios',         // JS library (server side)
            'go-http-client' // Golang
        ];

        foreach ($botSignatures as $bot) {
            if (strpos($userAgent, $bot) !== false) {
                return true;
            }
        }

        return false;
    }
}
