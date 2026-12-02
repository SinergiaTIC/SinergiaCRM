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
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
require_once 'SticInclude/Portal/OAuthUtils.php';
require_once 'SticInclude/Portal/AuthUtils.php';

$GLOBALS['log']->debug("PortalOAuthToken - " . $_SERVER['REQUEST_METHOD']);
global $db;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Introspection is protected: it carries no auth by itself, so it may
    // only be used by a registered portal client (client_id), and only
    // reports on Bearer tokens — unexchanged authorization codes are never
    // reported as valid.
    $clientId = $_GET['client_id'] ?? '';
    $client = BeanFactory::getBean('OAuth2Clients', $clientId);
    if (!$client || !$client->id || $client->deleted == 1 || $client->allowed_grant_type !== 'portal_authorization_code') {
        http_response_code(401); echo json_encode(['error' => 'invalid_client']); exit;
    }
    $tokenVal = $_GET['access_token'] ?? '';
    $t = BeanFactory::newBean('OAuth2Tokens');
    $t->retrieve_by_string_fields(['access_token' => hash('sha256', $tokenVal)]);
    if (!$t->id || $t->token_type !== 'Bearer' || $t->token_is_revoked == '1') { http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit; }
    if (!empty($t->access_token_expires) && strtotime($t->access_token_expires) < time()) {
        http_response_code(401); echo json_encode(['error' => 'token_expired']); exit;
    }
    // Introspection must report on tokens belonging to the requesting client (H-5)
    if ($t->client !== $clientId) { http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit; }
    // User must still be active
    $descParts = explode('|', $t->description ?? '');
    $portalType = $descParts[0] ?? '';
    $portalId = $descParts[1] ?? '';
    $portalModule = ($portalType === 'Contact') ? 'Contacts' : (($portalType === 'Account') ? 'Accounts' : '');
    if ($portalModule !== '' && $portalId !== '') {
        $pBean = BeanFactory::getBean($portalModule, $portalId);
        if (!$pBean || !$pBean->id || $pBean->deleted == 1 || (isset($pBean->stic_portal_enabled) && !$pBean->stic_portal_enabled)) {
            http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit;
        }
    }
    // Portal info is stored in the description field as "Contact|{id}" or "Account|{id}"
    $descParts = explode('|', $t->description ?? '');
    $portalType = $descParts[0] ?? '';
    $portalModule = '';
    if ($portalType === 'Contact') {
        $portalModule = 'Contacts';
    } elseif ($portalType === 'Account') {
        $portalModule = 'Accounts';
    }
    echo json_encode([
        'valid' => true,
        'portal_type' => $portalModule,
        'portal_id' => $descParts[1] ?? '',
    ]);
    exit;
}

// Introspection via POST (review H-5): preferred method, authenticates
// confidential clients with client_secret.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['grant_type'] ?? '') === 'introspect') {
    $clientId = $_POST['client_id'] ?? '';
    $clientSecret = $_POST['client_secret'] ?? '';
    $tokenVal = $_POST['access_token'] ?? '';
    $client = SticPortalOAuthUtils::validateClient($clientId, '', $clientSecret);
    if (!$client) { http_response_code(401); echo json_encode(['error' => 'invalid_client']); exit; }
    $t = BeanFactory::newBean('OAuth2Tokens');
    $t->retrieve_by_string_fields(['access_token' => hash('sha256', $tokenVal)]);
    if (!$t->id || $t->token_type !== 'Bearer' || $t->token_is_revoked == '1') { http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit; }
    if (!empty($t->access_token_expires) && strtotime($t->access_token_expires) < time()) {
        http_response_code(401); echo json_encode(['error' => 'token_expired']); exit;
    }
    if ($t->client !== $clientId) { http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit; }
    $descParts = explode('|', $t->description ?? '');
    $portalType = $descParts[0] ?? '';
    $portalModule = ($portalType === 'Contact') ? 'Contacts' : (($portalType === 'Account') ? 'Accounts' : '');
    $portalId = $descParts[1] ?? '';
    if ($portalModule !== '' && $portalId !== '') {
        $pBean = BeanFactory::getBean($portalModule, $portalId);
        if (!$pBean || !$pBean->id || $pBean->deleted == 1 || (isset($pBean->stic_portal_enabled) && !$pBean->stic_portal_enabled)) {
            http_response_code(401); echo json_encode(['error' => 'invalid_token']); exit;
        }
    }
    echo json_encode(['valid' => true, 'portal_type' => $portalModule, 'portal_id' => $portalId]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'method_not_allowed']); exit; }

$grantType    = $_POST['grant_type'] ?? '';
$code         = $_POST['code'] ?? '';
$clientId     = $_POST['client_id'] ?? '';
$clientSecret = $_POST['client_secret'] ?? '';
$redirectUri  = $_POST['redirect_uri'] ?? '';
$refreshToken = $_POST['refresh_token'] ?? '';
$codeVerifier  = $_POST['code_verifier'] ?? '';

if ($grantType === 'authorization_code') {
    if (empty($code) || empty($clientId) || empty($redirectUri)) { http_response_code(400); echo json_encode(['error' => 'invalid_request']); exit; }
    $client = SticPortalOAuthUtils::validateClient($clientId, $redirectUri, $clientSecret, true);
    if (!$client) { http_response_code(400); echo json_encode(['error' => 'invalid_client']); exit; }

    // Retrieve auth code via Bean
    $authCode = BeanFactory::newBean('OAuth2Tokens');
    $authCode->retrieve_by_string_fields(['access_token' => hash('sha256', $code)]);
    if (!$authCode->id || $authCode->token_type !== 'auth_code'
        || strtotime($authCode->access_token_expires) < time() || $authCode->client !== $clientId) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }

    // PKCE validation (review H-3): if a challenge was stored, verify the verifier
    $storedChallenge = $authCode->refresh_token ?? ''; // challenge stored here
    if (!empty($storedChallenge) && strpos($storedChallenge, ':') !== false) {
        list($challenge, $method) = explode(':', $storedChallenge, 2);
        if ($method === 'S256') {
            $computed = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
        } else {
            $computed = $codeVerifier;
        }
        if (!hash_equals($challenge, $computed)) {
            http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
        }
    }

    // Atomic consumption (review H-7): only revoke if not already revoked
    global $db;
    $revResult = $db->query("UPDATE oauth2tokens SET token_is_revoked = 1 WHERE id = " . $db->quoted($authCode->id) . " AND token_is_revoked = 0");
    if ($db->getAffectedRowCount($revResult) !== 1) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }

    // Parse portal info from description: "Contact|00000a55..." or "Account|00000b66..."
    $descParts = explode('|', $authCode->description ?? '');
    $portalType = $descParts[0] ?? '';
    $portalId   = $descParts[1] ?? '';

    // Issue new tokens via Bean
    $at = bin2hex(random_bytes(32));
    $rt = bin2hex(random_bytes(32));
    $atExp = date('Y-m-d H:i:s', time() + 3600);
    $rtExp = date('Y-m-d H:i:s', time() + 2592000);

    $token = BeanFactory::newBean('OAuth2Tokens');
    $token->id = create_guid();
    $token->new_with_id = true;
    $token->access_token = hash('sha256', $at);
    $token->access_token_expires = $atExp;
    $token->refresh_token = hash('sha256', $rt);
    $token->refresh_token_expires = $rtExp;
    $token->token_type = 'Bearer';
    $token->token_is_revoked = 0;
    $token->description = $authCode->description;
    $token->client = $clientId;
    $token->save();

    $emailBeanModule = '';
    if ($portalType === 'Contact') {
        $emailBeanModule = 'Contacts';
    } elseif ($portalType === 'Account') {
        $emailBeanModule = 'Accounts';
    }

    $user = null;
    if ($emailBeanModule !== '') {
        $er = $db->limitQuery(
            "SELECT ea.email_address FROM email_addr_bean_rel eabr"
            . " JOIN email_addresses ea ON ea.id = eabr.email_address_id"
            . " WHERE eabr.bean_id=" . $db->quoted($portalId)
            . " AND eabr.bean_module=" . $db->quoted($emailBeanModule)
            . " AND eabr.primary_address=1 AND eabr.deleted=0 AND ea.deleted=0", 0, 1);
        $emailRow = $db->fetchByAssoc($er);
        $user = [
            'id' => $portalId,
            'email' => $emailRow['email_address'] ?? '',
        ];
    }

    echo json_encode([
        'access_token' => $at,
        'token_type' => 'Bearer',
        'expires_in' => 3600,
        'refresh_token' => $rt,
        'portal_id' => $portalId,
        'portal_type' => $emailBeanModule,
        'user' => $user,
    ]);
    exit;
}

if ($grantType === 'refresh_token') {
    if (empty($refreshToken) || empty($clientId)) { http_response_code(400); echo json_encode(['error' => 'invalid_request']); exit; }
    $client = SticPortalOAuthUtils::validateClient($clientId, '', $clientSecret);
    if (!$client) { http_response_code(400); echo json_encode(['error' => 'invalid_client']); exit; }

    // Retrieve old token via Bean (for validation)
    $old = BeanFactory::newBean('OAuth2Tokens');
    $old->retrieve_by_string_fields(['refresh_token' => hash('sha256', $refreshToken)]);
    // The refresh token must belong to the requesting client (stolen-token / cross-client protection)
    if (!$old->id || $old->client !== $clientId) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }
    // Validate refresh token expiry (review H-1)
    if (!empty($old->refresh_token_expires) && strtotime($old->refresh_token_expires) < time()) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }
    if ($old->token_is_revoked == '1') {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }
    // Validate the portal user is still active (review H-1)
    $descParts = explode('|', $old->description ?? '');
    $portalType = $descParts[0] ?? '';
    $portalId = $descParts[1] ?? '';
    $portalModule = ($portalType === 'Contact') ? 'Contacts' : (($portalType === 'Account') ? 'Accounts' : '');
    if ($portalModule !== '' && $portalId !== '') {
        $pBean = BeanFactory::getBean($portalModule, $portalId);
        if (!$pBean || !$pBean->id || $pBean->deleted == 1 || (isset($pBean->stic_portal_enabled) && !$pBean->stic_portal_enabled)) {
            http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
        }
    }
    // Atomic consumption (review H-7)
    global $db;
    $revResult = $db->query("UPDATE oauth2tokens SET token_is_revoked = 1 WHERE id = " . $db->quoted($old->id) . " AND token_is_revoked = 0");
    if ($db->getAffectedRowCount($revResult) !== 1) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }

    $at = bin2hex(random_bytes(32));
    $rt = bin2hex(random_bytes(32));
    $atExp = date('Y-m-d H:i:s', time() + 3600);
    $rtExp = date('Y-m-d H:i:s', time() + 2592000);

    $token = BeanFactory::newBean('OAuth2Tokens');
    $token->id = create_guid();
    $token->new_with_id = true;
    $token->access_token = hash('sha256', $at);
    $token->access_token_expires = $atExp;
    $token->refresh_token = hash('sha256', $rt);
    $token->refresh_token_expires = $rtExp;
    $token->token_type = 'Bearer';
    $token->token_is_revoked = 0;
    $token->description = $old->description;
    $token->client = $old->client;
    $token->save();

    echo json_encode(["access_token" => $at, "token_type" => "Bearer", "expires_in" => 3600, "refresh_token" => $rt]);
    exit;
}

http_response_code(400); echo json_encode(['error' => 'unsupported_grant_type']);
