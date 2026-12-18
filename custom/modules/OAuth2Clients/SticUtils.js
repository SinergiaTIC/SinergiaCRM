/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by
 * the Free Software Foundation.
 *
 * You can contact SinergiaTIC Association at email address info@sinergiacrm.org.
 */

/* HEADER */
// Set module name
var module = "OAuth2Clients";

/**
 * Portal client form: the secret only makes sense for confidential clients.
 * Hide the field (and disable it, so it is not posted) otherwise. The initial
 * state is synced on load and again on every change of the checkbox.
 */
function sticSyncPortalSecret() {
    var cb = document.getElementById("is_confidential");
    var inp = document.getElementById("new_secret");
    if (!cb || !inp) {
        return;
    }
    var on = cb.checked;
    // The form is rendered with Bootstrap divs (not a table): hide the whole
    // row item, which contains BOTH the label ("Clave del cliente") and the
    // input, not just the input container.
    var row = inp.closest(".edit-view-row-item") || inp.closest(".col-xs-12") || inp.closest("tr") || inp.parentElement;
    if (row) {
        row.style.display = on ? "" : "none";
    }
    inp.disabled = !on; // disabled inputs are not posted
}

(function () {
    function init() {
        sticSyncPortalSecret();
        document.addEventListener("change", function (e) {
            if (e.target && e.target.id === "is_confidential") {
                sticSyncPortalSecret();
            }
        });
    }
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
