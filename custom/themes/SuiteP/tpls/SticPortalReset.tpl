{*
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
 *}
{literal}
<!DOCTYPE html>
<html lang="{/literal}{$LANG}{literal}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{/literal}{$TITLE|escape}{literal}</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Lato:400,700&display=swap">
  <link rel="stylesheet" href="{/literal}{$CSS_LINK}{literal}">
</head>{/literal}

<body>
  <div class="card">
    <h1>{$MOD.LBL_PORTAL_UI_RESET_PASSWORD}</h1>
{if $ERROR}
  <div class="msg msg-error" role="alert">{$ERROR|escape}</div>
{/if}
{if $MESSAGE}
  <div class="msg msg-success" role="alert" aria-live="polite">{$MESSAGE|escape}</div>
{/if}
    <form method="post">
      <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}">
      <input type="text" name="reset_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;">
      <label for="reset-username">{$MOD.LBL_PORTAL_UI_USERNAME}</label>
      <input type="text" id="reset-username" name="username" autocomplete="username" required>
      <button type="submit" class="btn">{$MOD.LBL_PORTAL_UI_SEND_RESET}</button>
    </form>
    <div class="links"><a href="index.php?entryPoint=sticPortalLogin">{$MOD.LBL_PORTAL_UI_BACK_LOGIN}</a></div>
  </div>
</body>

</html>