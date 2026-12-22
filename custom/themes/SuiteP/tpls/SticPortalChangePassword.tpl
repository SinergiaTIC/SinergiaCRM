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
    <title>{/literal}{$MOD.LBL_PORTAL_UI_CHANGE_PASSWORD|escape}{literal}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Lato:400,700&display=swap">
    <link rel="stylesheet" href="{/literal}{$CSS_LINK}{literal}">
    <script>
      // STIC-Custom 20261203 AAM - Password visibility toggle with eye icons (inline SVG, no external assets)
      var STIC_EYE = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
      var STIC_EYE_OFF = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
      function sticPwToggle(btn) {
        var input = btn.parentNode.querySelector('input');
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? STIC_EYE_OFF : STIC_EYE;
        btn.title = show ? '{/literal}{$MOD.LBL_PORTAL_UI_HIDE_PASSWORD|escape:javascript}{literal}' : '{/literal}{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD|escape:javascript}{literal}';
        btn.setAttribute('aria-label', btn.title);
      }
    </script>
  </head>{/literal}

  <body>
    <div class="card">
      <h1>{$MOD.LBL_PORTAL_UI_CHANGE_PASSWORD}</h1>
    {if $ERROR}<div class="msg msg-error" role="alert">{$ERROR|escape}</div>{/if}
    {if $SUCCESS}
      <div class="msg msg-success" role="alert" aria-live="polite">{$MOD.LBL_PORTAL_UI_PASSWORD_SUCCESS}</div>
      <div class="links"><a href="index.php?entryPoint=sticPortalLogin">{$MOD.LBL_PORTAL_UI_BACK_PORTAL}</a></div>
    {else}
      <div class="help">{$PW_POLICY_HELP}</div>
        <form method="post">
          <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}">
          <label for="pw-current">{$MOD.LBL_PORTAL_UI_CURRENT_PASSWORD}</label>
          <div style="position:relative;">
            <input type="password" id="pw-current" class="pw-input" name="current_password" required autocomplete="current-password" style="padding-right:40px;">
            <button type="button" class="pw-toggle" tabindex="-1" onclick="sticPwToggle(this)" title="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}" aria-label="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
          </div>
          <label for="pw-new">{$MOD.LBL_PORTAL_UI_NEW_PASSWORD}</label>
          <div style="position:relative;">
            <input type="password" id="pw-new" class="pw-input" name="new_password" required autocomplete="new-password" style="padding-right:40px;">
            <button type="button" class="pw-toggle" tabindex="-1" onclick="sticPwToggle(this)" title="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}" aria-label="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
          </div>
          <label for="pw-confirm">{$MOD.LBL_PORTAL_UI_CONFIRM_NEW_PASSWORD}</label>
          <div style="position:relative;">
            <input type="password" id="pw-confirm" class="pw-input" name="confirm_password" required autocomplete="new-password" style="padding-right:40px;">
            <button type="button" class="pw-toggle" tabindex="-1" onclick="sticPwToggle(this)" title="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}" aria-label="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
          </div>
          <button type="submit" class="btn">{$MOD.LBL_PORTAL_UI_CHANGE_PASSWORD}</button>
        </form>
      {/if}
      <div class="links"><a href="index.php?entryPoint=sticPortalLogout">{$MOD.LBL_PORTAL_UI_LOGOUT}</a></div>
    </div>
  </body>

  </html>