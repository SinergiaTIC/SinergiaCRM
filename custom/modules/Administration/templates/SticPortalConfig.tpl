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
<style>
.portal-msg{margin:10px 0;padding:10px;border-radius:4px;font-size:13px}
.portal-msg-success{background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9}
.portal-msg-warning{background:#fff3e0;color:#e65100;border:1px solid #ffe0b2}
.portal-logo-preview{max-height:40px;margin-top:5px}
.portal-input-narrow{width:80px}
.inline-help-content{display:none}
</style>
{/literal}

{if isset($smarty.get.portal_msg)}
<div class="portal-msg {if $smarty.get.portal_msg|strpos:"ok" !== false}portal-msg-success{else}portal-msg-warning{/if}">
    {if $smarty.get.portal_msg|strpos:"apply" !== false}Portal tab: {if $smarty.get.portal_msg|strpos:"ok" !== false}Added successfully. Check a Contact detail view.{else}Already exists (no changes needed).{/if}
    {else}Portal tab: {if $smarty.get.portal_msg|strpos:"ok" !== false}Removed successfully.{else}Not found (already removed).{/if}
    {/if}
</div>
{/if}

<form method="post" action="index.php?module=Administration&action=sticportalconfig_save" enctype="multipart/form-data">
    <input type="hidden" name="portal_config_token" value="{$PORTAL_CONFIG_TOKEN}">

<table width="100%" border="0" cellspacing="0" cellpadding="0" class="actionsContainer">
<tr><td>
    <input type="submit" class="button primary" value="{$APP.LBL_SAVE_BUTTON_LABEL}" title="{$APP.LBL_SAVE_BUTTON_TITLE}" accesskey="a">&nbsp;
    <input type="button" class="button" onclick="document.location.href='index.php?module=Administration&action=index'" value="{$APP.LBL_CANCEL_BUTTON_LABEL}" title="{$APP.LBL_CANCEL_BUTTON_TITLE}">
</td></tr>
</table>

<!-- GENERAL -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_GENERAL}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_TITLE}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="1" aria-describedby="qtip-1"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_TITLE_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="text" name="PORTAL_TITLE" value="{$SETTINGS.PORTAL_TITLE|escape}" size="40" style="max-width:100%;"></td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_HOME_URL}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="2" aria-describedby="qtip-2"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_HOME_URL_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="text" name="PORTAL_HOME_URL" value="{$SETTINGS.PORTAL_HOME_URL|escape}" size="40" style="max-width:100%;"></td>
</tr>
{if $PORTAL_LOGO_ERROR}
<script type='text/javascript'>
{literal}$(function(){alert('{/literal}{$PORTAL_LOGO_ERROR|escape}{literal}');});{/literal}
</script>
{/if}
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_CURRENT_LOGO}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="20" aria-describedby="qtip-20"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_CURRENT_LOGO_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        {if $LOGO_URL}<img src="{$LOGO_URL|escape}" class="portal-logo-preview" alt="Portal Logo">{else}<em>{$MOD.LBL_STIC_PORTAL_NO_LOGO}</em>{/if}
    </td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_LOGO_WIDTH}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="3" aria-describedby="qtip-3"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_LOGO_WIDTH_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_LOGO_WIDTH" value="{$SETTINGS.PORTAL_LOGO_WIDTH|default:'212'}" min="0" class="portal-input-narrow" style="max-width:100%;"></td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_LOGO}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="19" aria-describedby="qtip-19"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_LOGO_HELP}</div>
    </td>
    <td width="75%" valign="middle" colspan="3">
        <input type="file" name="portal_logo_file" accept="image/png,image/jpeg">
    </td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_USERNAME_FIELD_CONTACTS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="15" aria-describedby="qtip-15"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_USERNAME_FIELD_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <select name="PORTAL_USERNAME_FIELD_CONTACTS" style="max-width:100%;">
            {html_options options=$USERNAME_FIELDS_CONTACTS selected=$SETTINGS.PORTAL_USERNAME_FIELD_CONTACTS|default:'email'}
        </select>
    </td>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_USERNAME_FIELD_ACCOUNTS}</td>
    <td width="25%" valign="middle">
        <select name="PORTAL_USERNAME_FIELD_ACCOUNTS" style="max-width:100%;">
            {html_options options=$USERNAME_FIELDS_ACCOUNTS selected=$SETTINGS.PORTAL_USERNAME_FIELD_ACCOUNTS|default:'email'}
        </select>
    </td>
</tr>
</table>

<!-- PASSWORD POLICIES -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_PASSWORD_POLICIES}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="4" aria-describedby="qtip-4"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_PASSWORD_MIN_LENGTH" value="{$SETTINGS.PORTAL_PASSWORD_MIN_LENGTH|default:'8'}" min="4" max="64" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_CHARACTERS}</td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_PASSWORD_HISTORY}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="5" aria-describedby="qtip-5"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_PASSWORD_HISTORY_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_PASSWORD_HISTORY_COUNT" value="{$SETTINGS.PORTAL_PASSWORD_HISTORY_COUNT|default:'0'}" min="0" max="50" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_DISABLED}</td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_PASSWORD_UPPER}</td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_PASSWORD_REQUIRE_UPPER" value="0">
               <input type="checkbox" name="PORTAL_PASSWORD_REQUIRE_UPPER" value="1" {if $SETTINGS.PORTAL_PASSWORD_REQUIRE_UPPER eq '1'}checked{/if}></td>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_PASSWORD_LOWER}</td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_PASSWORD_REQUIRE_LOWER" value="0">
               <input type="checkbox" name="PORTAL_PASSWORD_REQUIRE_LOWER" value="1" {if $SETTINGS.PORTAL_PASSWORD_REQUIRE_LOWER eq '1'}checked{/if}></td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_PASSWORD_NUMBER}</td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_PASSWORD_REQUIRE_NUMBER" value="0">
               <input type="checkbox" name="PORTAL_PASSWORD_REQUIRE_NUMBER" value="1" {if $SETTINGS.PORTAL_PASSWORD_REQUIRE_NUMBER eq '1'}checked{/if}></td>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_PASSWORD_SPECIAL}</td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_PASSWORD_REQUIRE_SPECIAL" value="0">
               <input type="checkbox" name="PORTAL_PASSWORD_REQUIRE_SPECIAL" value="1" {if $SETTINGS.PORTAL_PASSWORD_REQUIRE_SPECIAL eq '1'}checked{/if}></td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_PASSWORD_EXPIRATION}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="6" aria-describedby="qtip-6"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_PASSWORD_EXPIRATION_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_PASSWORD_EXPIRATION_DAYS" value="{$SETTINGS.PORTAL_PASSWORD_EXPIRATION_DAYS|default:'0'}" min="0" max="365" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_NEVER}</td>
    <td width="25%" scope="row" valign="middle"></td>
    <td width="25%" valign="middle"></td>
</tr>
</table>

<!-- SECURITY -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_SECURITY}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_MAX_ATTEMPTS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="7" aria-describedby="qtip-7"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_MAX_ATTEMPTS_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_MAX_FAILED_ATTEMPTS" value="{$SETTINGS.PORTAL_MAX_FAILED_ATTEMPTS|default:'5'}" min="1" max="100" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_ATTEMPTS}</td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_LOCKOUT_DURATION}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="8" aria-describedby="qtip-8"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_LOCKOUT_DURATION_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_LOCKOUT_DURATION_MINUTES" value="{$SETTINGS.PORTAL_LOCKOUT_DURATION_MINUTES|default:'30'}" min="1" max="1440" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_MINUTES}</td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_REMEMBER_ME}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="9" aria-describedby="qtip-9"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_REMEMBER_ME_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_REMEMBER_ME_DAYS" value="{$SETTINGS.PORTAL_REMEMBER_ME_DAYS|default:'30'}" min="1" max="365" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_DAYS}</td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_SESSION_TIMEOUT}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="10" aria-describedby="qtip-10"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_SESSION_TIMEOUT_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_SESSION_TIMEOUT_MINUTES" value="{$SETTINGS.PORTAL_SESSION_TIMEOUT_MINUTES|default:'60'}" min="1" max="1440" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_MINUTES}</td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_AUDIT_RETENTION}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="11" aria-describedby="qtip-11"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_AUDIT_RETENTION_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_AUDIT_RETENTION_DAYS" value="{$SETTINGS.PORTAL_AUDIT_RETENTION_DAYS|default:'365'}" min="0" max="3650" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_DAYS}</td>
    <td width="25%" scope="row" valign="middle">{$MOD.LBL_STIC_PORTAL_CONCURRENT_SESSIONS}</td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_ALLOW_CONCURRENT_SESSIONS" value="0">
               <input type="checkbox" name="PORTAL_ALLOW_CONCURRENT_SESSIONS" value="1" {if $SETTINGS.PORTAL_ALLOW_CONCURRENT_SESSIONS eq '1'}checked{/if}></td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_INVITATION_LIMIT}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="11b" aria-describedby="qtip-11b"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_INVITATION_LIMIT_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_INVITATION_LIMIT" value="{$SETTINGS.PORTAL_INVITATION_LIMIT|default:'100'}" min="1" max="999" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_RECORDS}</td>
    <td width="25%" scope="row" valign="middle"></td>
    <td width="25%" valign="middle"></td>
</tr>
</table>

<!-- MAGIC LINK -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_MAGIC_LINK}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_MAGIC_ENABLED}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="12" aria-describedby="qtip-12"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_MAGIC_ENABLED_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="hidden" name="PORTAL_MAGIC_LINK_ENABLED" value="0">
               <input type="checkbox" name="PORTAL_MAGIC_LINK_ENABLED" value="1" {if $SETTINGS.PORTAL_MAGIC_LINK_ENABLED eq '1'}checked{/if}></td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_MAGIC_EXPIRATION}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="13" aria-describedby="qtip-13"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_MAGIC_EXPIRATION_HELP}</div>
    </td>
    <td width="25%" valign="middle"><input type="number" name="PORTAL_MAGIC_LINK_EXP_MIN" value="{$SETTINGS.PORTAL_MAGIC_LINK_EXP_MIN|default:'15'}" min="1" max="1440" class="portal-input-narrow"> {$MOD.LBL_STIC_PORTAL_MINUTES}</td>
</tr>
</table>

<!-- EMAIL TEMPLATES -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_EMAIL_TEMPLATES}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_TEMPLATE_CONTACTS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="15" aria-describedby="qtip-15"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_TEMPLATE_CONTACTS_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <select name="PORTAL_TMPL_CRED_CONTACTS" style="max-width:100%;">{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_CRED_CONTACTS}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_CRED_CONTACTS]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="16" aria-describedby="qtip-16"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <select name="PORTAL_TMPL_CRED_ACCOUNTS" style="max-width:100%;">{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_CRED_ACCOUNTS}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_CRED_ACCOUNTS]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
</tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_TEMPLATE_RESET}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="17" aria-describedby="qtip-17"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_TEMPLATE_RESET_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <select name="PORTAL_TMPL_RESET" style="max-width:100%;">{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_RESET}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_RESET]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_TEMPLATE_MAGIC}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="18" aria-describedby="qtip-18"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_TEMPLATE_MAGIC_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <select name="PORTAL_TMPL_MAGIC" style="max-width:100%;">{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_MAGIC}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_MAGIC]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
</tr>
</table>

<!-- SECURITY NOTIFICATIONS -->
<table width="100%" border="0" cellspacing="1" cellpadding="2" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_NOTIFICATIONS}</h4></th></tr>
<tr>
    <td colspan="4" style="padding: 4px 12px; color: #555; font-size: 12px;">
        {$MOD.LBL_STIC_PORTAL_NOTIFICATIONS_HELP}
    </td>
</tr>
<tr>
    <td width="40%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED}
        <i class="inline-help glyphicon glyphicon-info-sign"></i>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED_HELP}</div>
        <input type="hidden" name="PORTAL_NOTIFY_PASSWORD_CHANGED" value="0">
               <input type="checkbox" name="PORTAL_NOTIFY_PASSWORD_CHANGED" value="1" {if $SETTINGS.PORTAL_NOTIFY_PASSWORD_CHANGED eq '1'}checked{/if}
               onchange="toggleNotifyTemplate(this, 'PORTAL_TMPL_NOTIFY_PWCHG')">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
    <td width="40%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN}
        <i class="inline-help glyphicon glyphicon-info-sign"></i>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN_HELP}</div>
        <input type="hidden" name="PORTAL_NOTIFY_NEW_LOGIN" value="0">
               <input type="checkbox" name="PORTAL_NOTIFY_NEW_LOGIN" value="1" {if $SETTINGS.PORTAL_NOTIFY_NEW_LOGIN eq '1'}checked{/if}
               onchange="toggleNotifyTemplate(this, 'PORTAL_TMPL_NOTIFY_LOGIN')">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
</tr>
<tr>
    <td width="40%" scope="row" valign="middle" style="padding-left:8px;">
        <select name="PORTAL_TMPL_NOTIFY_PWCHG" style="max-width:100%;" {if $SETTINGS.PORTAL_NOTIFY_PASSWORD_CHANGED neq '1'}disabled{/if}>{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_NOTIFY_PWCHG}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_NOTIFY_PWCHG]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
    <td width="40%" scope="row" valign="middle" style="padding-left:8px;">
        <select name="PORTAL_TMPL_NOTIFY_LOGIN" style="max-width:100%;" {if $SETTINGS.PORTAL_NOTIFY_NEW_LOGIN neq '1'}disabled{/if}>{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_NOTIFY_LOGIN}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_NOTIFY_LOGIN]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
</tr>
<tr>
    <td width="40%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED}
        <i class="inline-help glyphicon glyphicon-info-sign"></i>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED_HELP}</div>
        <input type="hidden" name="PORTAL_NOTIFY_ACCOUNT_LOCKED" value="0">
               <input type="checkbox" name="PORTAL_NOTIFY_ACCOUNT_LOCKED" value="1" {if $SETTINGS.PORTAL_NOTIFY_ACCOUNT_LOCKED eq '1'}checked{/if}
               onchange="toggleNotifyTemplate(this, 'PORTAL_TMPL_NOTIFY_LOCK')">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
    <td width="40%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED}
        <i class="inline-help glyphicon glyphicon-info-sign"></i>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED_HELP}</div>
        <input type="hidden" name="PORTAL_NOTIFY_RESET_REQUESTED" value="0">
               <input type="checkbox" name="PORTAL_NOTIFY_RESET_REQUESTED" value="1" {if $SETTINGS.PORTAL_NOTIFY_RESET_REQUESTED eq '1'}checked{/if}
               onchange="toggleNotifyTemplate(this, 'PORTAL_TMPL_NOTIFY_RESET')">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
</tr>
<tr>
    <td width="40%" scope="row" valign="middle" style="padding-left:8px;">
        <select name="PORTAL_TMPL_NOTIFY_LOCK" style="max-width:100%;" {if $SETTINGS.PORTAL_NOTIFY_ACCOUNT_LOCKED neq '1'}disabled{/if}>{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_NOTIFY_LOCK}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_NOTIFY_LOCK]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
    <td width="40%" scope="row" valign="middle" style="padding-left:8px;">
        <select name="PORTAL_TMPL_NOTIFY_RESET" style="max-width:100%;" {if $SETTINGS.PORTAL_NOTIFY_RESET_REQUESTED neq '1'}disabled{/if}>{html_options options=$EMAIL_TEMPLATES selected=$SETTINGS.PORTAL_TMPL_NOTIFY_RESET}</select>
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CREATE|escape}" onclick="document.location.href='index.php?module=EmailTemplates&action=EditView'">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_EDIT|escape}" onclick="var s=document.querySelector('[name=PORTAL_TMPL_NOTIFY_RESET]'); if(s.value) document.location.href='index.php?module=EmailTemplates&action=EditView&record='+s.value;">
    </td>
    <td width="10%" valign="middle">&nbsp;</td>
</tr>
</table>

<!-- BULK ACTIONS -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_BULK_ACTIONS}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_CLEAR_LOCKOUTS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="23" aria-describedby="qtip-23"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_CLEAR_LOCKOUTS_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CLEAR_LOCKOUTS|escape}" onclick="if(confirm('{$MOD.LBL_STIC_PORTAL_CONFIRM_CLEAR_LOCKOUTS|escape}')) document.location.href='index.php?module=Administration&action=sticportalconfig_clearlockouts&token={$PORTAL_CONFIG_TOKEN}';">
    </td>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_CLEAR_SESSIONS}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="24" aria-describedby="qtip-24"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_CLEAR_SESSIONS_HELP}</div>
    </td>
    <td width="25%" valign="middle">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_CLEAR_SESSIONS|escape}" onclick="if(confirm('{$MOD.LBL_STIC_PORTAL_CONFIRM_CLEAR_SESSIONS|escape}')) document.location.href='index.php?module=Administration&action=sticportalconfig_clearsessions&token={$PORTAL_CONFIG_TOKEN}';">
    </td>
</tr>
</table>

<!-- LOGIN AUDIT LOG -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_LOGIN_AUDIT}</h4></th></tr>
<tr>
    <td width="25%" scope="row" valign="middle">
        {$MOD.LBL_STIC_PORTAL_LOGIN_AUDIT}
        <i class="inline-help glyphicon glyphicon-info-sign" data-hasqtip="14" aria-describedby="qtip-14"></i>
<script>$(this).prev("i.inline-help").removeAttr("data-hasqtip");setInlineHelpQtip();</script>
        <div class="inline-help-content">{$MOD.LBL_STIC_PORTAL_LOGIN_AUDIT_HELP}</div>
    </td>
    <td width="75%" valign="middle">
        <input type="button" class="button" value="{$MOD.LBL_STIC_PORTAL_VIEW_LOG|escape}" onclick="document.location.href='index.php?module=stic_Portal_Login_Audit&action=index&return_module=Administration&return_action=sticportalconfig'">
    </td>
</tr>
</table>

<!-- LOCKED IPs -->
<table width="100%" border="0" cellspacing="1" cellpadding="0" class="edit view" style="table-layout:fixed;">
<tr><th align="left" scope="row" colspan="4"><h4>{$MOD.LBL_STIC_PORTAL_LOCKED_IPS|default:'Locked IPs'}</h4></th></tr>
<tr>
    <td colspan="4" valign="middle">
        {if $LOCKED_IPS}
        <table width="100%" border="0" cellspacing="1" cellpadding="2" class="list view">
        <thead>
            <tr>
                <th>IP Address</th>
                <th>Failed Attempts</th>
                <th>Locked Until</th>
                <th>Last Attempt</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        {foreach from=$LOCKED_IPS item=ip}
            <tr>
                <td>{$ip.ip_address|escape}</td>
                <td>{$ip.failed_attempts|escape}</td>
                <td>{$ip.locked_until|escape}</td>
                <td>{$ip.last_attempt|escape}</td>
                <td><a class="button" href="index.php?module=Administration&action=sticportalconfig_cleariplockout&ip={$ip.ip_address|escape:url}&token={$PORTAL_CONFIG_TOKEN}">Unlock</a></td>
            </tr>
        {/foreach}
        </tbody>
        </table>
        {else}
        <em>{$MOD.LBL_STIC_PORTAL_NO_LOCKED_IPS|default:'No IPs currently locked.'}</em>
        {/if}
    </td>
</tr>
</table>

<table width="100%" border="0" cellspacing="0" cellpadding="0" class="actionsContainer">
<tr><td>
    <input type="submit" class="button primary" value="{$APP.LBL_SAVE_BUTTON_LABEL}" title="{$APP.LBL_SAVE_BUTTON_TITLE}" accesskey="a">&nbsp;
    <input type="button" class="button" onclick="document.location.href='index.php?module=Administration&action=index'" value="{$APP.LBL_CANCEL_BUTTON_LABEL}" title="{$APP.LBL_CANCEL_BUTTON_TITLE}">
</td></tr>
</table>

</form>

{literal}
<script>
$(function() {
    $("i.inline-help").removeAttr("data-hasqtip");
    setInlineHelpQtip();
});
function toggleNotifyTemplate(checkbox, templateName) {
    var sel = document.querySelector('[name="' + templateName + '"]');
    if (sel) { sel.disabled = !checkbox.checked; }
}
</script>
{/literal}
