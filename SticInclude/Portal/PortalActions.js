/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2026 SinergiaTIC Association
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
 */

// Portal Actions popup — shared between Accounts and Contacts, and between the
// detail view (single record) and the list view (the selected records).
// PortalPopupUtils::echoPortalActionsPopup() injects the popup HTML (with the
// STIC.portalClients / getPortalInvitationLimit() data) in both views.

// The detail view always has STIC.record.id set (SticViews::preDisplay); on list
// views STIC.record is an empty object, so the popup acts on the mass[] selection.
function portalActionsIsListView() {
    return !(typeof STIC !== "undefined" && STIC.record && STIC.record.id);
}

function portalActionTargetIds() {
    if (!portalActionsIsListView()) {
        return [STIC.record.id];
    }
    var ids = [];
    // Multi-page selection: SuiteCRM stores all selected IDs
    // in MassUpdate.uid when navigating across pages.
    if (typeof document.MassUpdate !== 'undefined' && document.MassUpdate.uid && document.MassUpdate.uid.value) {
        var uidVal = document.MassUpdate.uid.value;
        uidVal.split(',').forEach(function (v) {
            v = v.trim();
            if (v) ids.push(v);
        });
    }
    if (ids.length === 0) {
        document.querySelectorAll('input[name="mass[]"]:checked').forEach(function (cb) {
            ids.push(cb.value);
        });
    }
    return ids;
}

function openPortalActionsPopup() {
    // On list views the action is a bulk one: require a selection and enforce
    // the configured invitation limit before opening the popup.
    if (portalActionsIsListView()) {
        if (typeof sugarListView === "undefined") return false;
        sugarListView.get_checks();
        var noSelectionMsg = SUGAR.language.get("app_strings", "LBL_LISTVIEW_NO_SELECTED") || "Please select at least one record.";
        if (sugarListView.get_checks_count() < 1) {
            alert(noSelectionMsg);
            return false;
        }
        var limit = (typeof getPortalInvitationLimit === "function") ? getPortalInvitationLimit() : 0;
        if (limit > 0 && sugarListView.get_checks_count() > limit) {
            alert((SUGAR.language.get("app_strings", "LBL_PORTAL_INVITATION_LIMIT_ALERT") || "The invitation limit has been exceeded.") + " (max: " + limit + ")");
            return false;
        }
    }

    var sel = document.getElementById("portalAppSelect");
    sel.innerHTML = "";
    // Apps first (alphabetical, as delivered by portalClients); the "Generic"
    // option always goes last so it stays at the bottom of the list.
    if (STIC.portalClients) {
        STIC.portalClients.forEach(function(c) {
            var opt = document.createElement("option");
            // The client id, not the redirect URL: several apps may share the
            // same callback URL and the URL value would make them indistinguishable
            opt.value = c.id;
            opt.textContent = c.name;
            sel.appendChild(opt);
        });
    }
    var genOpt = document.createElement("option");
    genOpt.value = "";
    genOpt.textContent = STIC.portalGenericLabel || "Generic (no specific app)";
    sel.appendChild(genOpt);
    // Default to the first option: the first app; Generic is only preselected
    // when it is the sole option (no specific apps defined).
    sel.selectedIndex = 0;
    portalActionSyncTemplateSelect();
    document.getElementById("portalActionsPopup").style.display = "flex";
    // Focus management: move focus to the first focusable element
    var firstFocusable = document.getElementById("portalActionType");
    if (firstFocusable) firstFocusable.focus();
}

// Populate the template select (default option + every email template) and
// preselect the default for the current action type — the same template the
// Portal Configuration settings use. When the action type changes, the
// selection follows the new default unless a custom template was picked.
function portalActionSyncTemplateSelect() {
    var tplSel = document.getElementById("portalTemplateSelect");
    if (!tplSel) return;
    var previous = tplSel.value;
    var defaults = STIC.portalTemplateDefaults || {};
    tplSel.innerHTML = "";
    var defOpt = document.createElement("option");
    defOpt.value = "";
    var _tplDef = SUGAR.language.get("Administration", "LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT");
    defOpt.textContent = (_tplDef && _tplDef !== "undefined") ? _tplDef : (STIC.portalTemplateDefaultLabel || "Default (Portal Configuration)");
    tplSel.appendChild(defOpt);
    (STIC.portalTemplates || []).forEach(function(t) {
        var opt = document.createElement("option");
        opt.value = t.id;
        opt.textContent = t.name;
        tplSel.appendChild(opt);
    });
    var action = document.getElementById("portalActionType").value;
    var defaultId = (defaults[action] && defaults[action] !== "undefined") ? defaults[action] : "";
    // Follow the action's default unless the user picked a custom template
    if (previous === "" || previous === defaults.invitation || previous === defaults.pwreset) {
        tplSel.value = defaultId;
    } else {
        tplSel.value = previous;
    }
}

function closePortalActionsPopup() {
    document.getElementById("portalActionsPopup").style.display = "none";
    window.portalActionInFlight = false;
    var btn = document.querySelector('.pap-btn-execute');
    if (btn) btn.disabled = false;
    // Return focus to the trigger button
    var trigger = document.querySelector('.portal-actions-btn, #portalActionsBtn');
    if (trigger) trigger.focus();
}

// Close the popup on ESCAPE key (accessibility)
document.addEventListener("keydown", function(e) {
    if (e.key === "Escape" || e.key === "Esc") {
        var popup = document.getElementById("portalActionsPopup");
        if (popup && popup.style.display === "flex") {
            closePortalActionsPopup();
        }
    }
});

function executePortalAction() {
    if (window.portalActionInFlight) return false;
    window.portalActionInFlight = true;
    var btn = document.querySelector('.pap-btn-execute');
    if (btn) btn.disabled = true;
    var action = document.getElementById("portalActionType").value;
    // The select holds client ids: resolve the redirect URL of the selected app
    var appId = document.getElementById("portalAppSelect").value;
    var redirectUri = "";
    (STIC.portalClients || []).forEach(function(c) {
        if (c.id === appId) redirectUri = c.url;
    });
    var ids = portalActionTargetIds();
    if (!ids.length) {
        alert(SUGAR.language.get("app_strings", "LBL_LISTVIEW_NO_SELECTED") || "Please select at least one record.");
        return false;
    }
    // Detail view returns to the record, list view back to the (filtered) list
    var returnAction = portalActionsIsListView() ? "index" : "DetailView";
    var templateId = document.getElementById("portalTemplateSelect") ? document.getElementById("portalTemplateSelect").value : "";
    if (!STIC.portalCsrf) {
        // Popup initialized without a session token — reload to get one
        location.reload();
        return false;
    }
    var params = "id=" + ids.join(",")
        + "&return_module=" + module
        + "&return_action=" + returnAction
        + "&redirect_uri=" + encodeURIComponent(redirectUri)
        + "&app_id=" + encodeURIComponent(appId)
        + "&template=" + encodeURIComponent(templateId)
        + "&portal_token=" + encodeURIComponent(STIC.portalCsrf);
    closePortalActionsPopup();
    if (action === "invitation") {
        location.href = "index.php?entryPoint=sticPortalInvitation&" + params;
    } else if (action === "pwreset") {
        location.href = "index.php?entryPoint=sticPortalResetRequest&" + params;
    }
}
