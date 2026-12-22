{*
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by
 * the Free Software Foundation.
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
 *}
<!DOCTYPE html>
<html lang="{$LANG}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$MOD.LBL_PORTAL_UI_SIGN_IN}</title>
  <link rel="stylesheet" href="{$CSS_LINK}">
</head>
<body>
  <div class="card">
    <h1>{$MOD.LBL_PORTAL_UI_SIGN_IN}</h1>
    <p style="text-align:center; margin-bottom:20px;">{$MOD.LBL_PORTAL_UI_MAGIC_CONFIRM}</p>
    <form method="post">
      <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}">
      <input type="hidden" name="token" value="{$TOKEN|escape}">
      <input type="hidden" name="id" value="{$ID|escape}">
      {if $OAUTH_CLIENT_ID}<input type="hidden" name="client_id" value="{$OAUTH_CLIENT_ID|escape}">{/if}
      {if $OAUTH_REDIRECT_URI}<input type="hidden" name="redirect_uri" value="{$OAUTH_REDIRECT_URI|escape}">{/if}
      {if $OAUTH_STATE}<input type="hidden" name="state" value="{$OAUTH_STATE|escape}">{/if}
      <button type="submit" class="btn stic-btn-mt">{$MOD.LBL_PORTAL_UI_SIGN_IN}</button>
    </form>
    <div class="links"><a href="index.php?entryPoint=sticPortalLogin">{$MOD.LBL_PORTAL_UI_BACK_LOGIN}</a></div>
  </div>
</body>
</html>
