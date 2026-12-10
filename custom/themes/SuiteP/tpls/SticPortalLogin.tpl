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
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{/literal}{$TITLE|escape}{literal}</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Lato:400,700&display=swap">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Lato", Lato, Arial, sans-serif;
      background: #f5f5f5;
      color: #333;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    .card {
      background: #fff;
      max-width: 400px;
      width: 100%;
      margin: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, .1);
      padding: 30px;
    }

    .logo {
      text-align: center;
      margin-bottom: 20px;
    }

    .logo img {
      max-height: 60px;
      max-width: {/literal}{$LOGO_WIDTH|intval|default:212}{literal}px;
    }

    h1 {
      text-align: center;
      font-size: 18px;
      margin-bottom: 20px;
      color: #333;
    }

    .msg {
      padding: 10px;
      border-radius: 4px;
      margin-bottom: 15px;
      font-size: 13px;
    }

    .msg-error {
      background: #fdecea;
      color: #c62828;
      border: 1px solid #f5c6cb;
    }

    .msg-success {
      background: #e8f5e9;
      color: #2e7d32;
      border: 1px solid #c8e6c9;
    }

    label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 5px;
      color: #555;
    }

    input[type="text"],
    input[type="password"],
    input.pw-input {
      display: block;
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
      margin-bottom: 15px;
    }

    input:focus {
      outline: none;
      border-color: #b5bc31;
      box-shadow: 0 0 0 2px rgba(181, 188, 49, .2);
    }

    .checkbox-label {
      display: flex;
      align-items: center;
      font-size: 13px;
      color: #666;
      margin-bottom: 15px;
    }

    .checkbox-label input {
      margin-right: 8px;
    }

    .btn {
      display: block;
      width: 100%;
      padding: 12px;
      background: #b5bc31;
      color: #fff;
      border: none;
      border-radius: 4px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      margin-bottom: 8px;
    }

    .btn:hover {
      background: #8a8f27;
    }


    .links {
      text-align: center;
      margin-top: 15px;
      font-size: 13px;
    }

    .links a {
      color: #b5bc31;
      text-decoration: none;
    }

    .tabs {
      display: flex;
      margin-bottom: 20px;
      border-bottom: 2px solid #e0e0e0;
    }

    .tabs button {
      flex: 1;
      background: none;
      border: none;
      padding: 10px;
      cursor: pointer;
      font-size: 14px;
      color: #666;
      border-bottom: 2px solid transparent;
      margin-bottom: -2px;
    }

    .tabs button.active {
      color: #b5bc31;
      border-bottom-color: #b5bc31;
      font-weight: 600;
    }

    .tab-content {
      display: none;
    }

    .tab-content.active {
      display: block;
    }

    .help {
      font-size: 12px;
      color: var(--lt-color-text-default, #555);
      margin-bottom: 15px;
      padding: 8px;
      background: #f5f5f5;
      border-radius: 4px;
    }

    .app-list {
      margin-top: 20px;
      padding: 12px;
      background: #f5f5f5;
      border-radius: 4px;
      font-size: 12px;
      color: #666;
      text-align: center;
    }

    .app-badge {
      display: inline-block;
      margin: 4px 8px;
      padding: 2px 10px;
      background: #e8e8e8;
      border-radius: 10px;
      font-size: 11px;
    }

    .honeypot {
      position: absolute;
      left: -9999px;
    }

    .pw-toggle {
      position: absolute;
      right: 6px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: #999;
      display: flex;
      align-items: center;
      padding: 4px;
      line-height: 0;
    }

    .pw-toggle:hover {
      color: #b5bc31;
    }

    .pw-toggle svg {
      display: block;
    }
  </style>
</head>

<body>
  <div class="card">
    <div class="logo">
      <img src="{/literal}{$LOGO_URL|escape}{literal}" alt="{/literal}{$TITLE|escape}{literal}">
    </div>
    <h1>{/literal}{$TITLE|escape}{literal}</h1>
  {/literal}
    {if $ERROR}<div class="msg msg-error">{$ERROR|escape}</div>{/if}
    {if $MESSAGE}<div class="msg msg-success">{$MESSAGE|escape}</div>{/if}
    {if $MAGIC_ENABLED}
      <div class="tabs">
        <button id="tab-pw" class="{if $MODE neq 'magic_link'}active{/if}"
          onclick="switchTab('password')">{$MOD.LBL_PORTAL_UI_PASSWORD}</button>
        <button id="tab-ml" class="{if $MODE eq 'magic_link'}active{/if}" onclick="switchTab('magic_link')">{$MOD.LBL_PORTAL_UI_MAGIC_LINK}</button>
      </div>
    {/if}
    <form method="post">
      <div class="honeypot" aria-hidden="true"><input type="text" name="portal_hp" tabindex="-1" autocomplete="off">
      </div>
      <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}">
      <input type="hidden" name="portal_mode" id="portal_mode" value="{$MODE|default:'password'}">
      {if $IS_OAUTH}
        <input type="hidden" name="client_id" value="{$OAUTH_CLIENT_ID|escape}">
        <input type="hidden" name="redirect_uri" value="{$OAUTH_REDIRECT_URI|escape}">
        <input type="hidden" name="state" value="{$OAUTH_STATE|escape}">
        <div class="help">{$MOD.LBL_PORTAL_UI_AUTHORIZE} <strong>{$OAUTH_CLIENT_NAME|default:$OAUTH_CLIENT_ID|escape|truncate:60}</strong></div>
      {/if}
      <div id="ct-password" class="tab-content {if $MODE neq 'magic_link'}active{/if}">
        <label>{$MOD.LBL_PORTAL_UI_USERNAME}</label><input type="text" name="username" autocomplete="username" required>
        <label>{$MOD.LBL_PORTAL_UI_PASSWORD}</label><div style="position:relative;"><input type="password" class="pw-input" name="password" autocomplete="current-password" style="padding-right:40px;"><button type="button" class="pw-toggle" onclick="sticPwToggle(this)" title="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}" aria-label="{$MOD.LBL_PORTAL_UI_SHOW_PASSWORD}"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
        <label class="checkbox-label"><input type="checkbox" name="remember" value="1">{$MOD.LBL_PORTAL_UI_REMEMBER_ME}</label>
        <button type="submit" class="btn">{$MOD.LBL_PORTAL_UI_SIGN_IN}</button>
      </div>
      {if $MAGIC_ENABLED}
        <div id="ct-magic" class="tab-content {if $MODE eq 'magic_link'}active{/if}">
            <label>{$MOD.LBL_PORTAL_UI_USERNAME}</label><input type="text" name="username_magic"
              onchange="document.querySelector('[name=username]').value=this.value">
            <button type="submit" class="btn btn-magic">{$MOD.LBL_PORTAL_UI_SEND_MAGIC}</button>
          </div>
        {/if}
      </form>

      <div class="links"><a href="index.php?entryPoint=sticPortalReset{if $OAUTH_CLIENT_ID}&client_id={$OAUTH_CLIENT_ID|escape:url}&redirect_uri={$OAUTH_REDIRECT_URI|escape:url}{if $OAUTH_STATE}&state={$OAUTH_STATE|escape:url}{/if}{/if}">{$MOD.LBL_PORTAL_UI_FORGOT}</a></div>
    </div>

          {literal}
      <script>
        function switchTab(m)
            {document.getElementById('portal_mode').value=m;document.getElementById('tab-pw').className=m==='password'?'active':'';document.getElementById('tab-ml').className=m==='magic_link'?'active':'';document.getElementById('ct-password').className='tab-content'+(m==='password'?' active':'');document.getElementById('ct-magic').className='tab-content'+(m==='magic_link'?' active':'');}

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
    </body>

    </html>
  {/literal}