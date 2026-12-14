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

// Set module name
var module = "stic_Organizational_Environment";

/* INCLUDES */
loadScript("include/javascript/moment.min.js");

/* VALIDATION DEPENDENCIES */
var validationDependencies = {
  start_date: "end_date",
  end_date: "start_date",
  stic_organizational_environment_accounts_name: "stic_organizational_environment_contacts_name",
  stic_organizational_environment_contacts_name: "stic_organizational_environment_accounts_name",
};

/* VALIDATION CALLBACKS */

// Must relate to either an account or a contact - Accounts
addToValidateCallback(
  getFormName(),
  "stic_organizational_environment_accounts_name",
  "related",
  false,
  SUGAR.language.get(module, "LBL_MUST_RELATE_TO_AN_ACCOUNT_OR_A_CONTACT"),
  () =>
    hasEnvironmentRelate(environmentFields.environmentAccount) ||
    hasEnvironmentRelate(environmentFields.environmentContact),
);

// Must relate to either an account or a contact - Contacts
addToValidateCallback(
  getFormName(),
  "stic_organizational_environment_contacts_name",
  "related",
  false,
  SUGAR.language.get(module, "LBL_MUST_RELATE_TO_AN_ACCOUNT_OR_A_CONTACT"),
  () =>
    hasEnvironmentRelate(environmentFields.environmentAccount) ||
    hasEnvironmentRelate(environmentFields.environmentContact),
);

// Only one environment record allowed at a time: filling one relate no longer clears the other,
// so having both filled is only possible by hand and is reported when saving.
addToValidateCallback(
  getFormName(),
  "stic_organizational_environment_accounts_name",
  "related",
  false,
  SUGAR.language.get(module, "LBL_ONLY_ONE_ENVIRONMENT_RECORD"),
  () => !hasBothEnvironmentRelates(),
);

// Only one environment record allowed at a time
addToValidateCallback(
  getFormName(),
  "stic_organizational_environment_contacts_name",
  "related",
  false,
  SUGAR.language.get(module, "LBL_ONLY_ONE_ENVIRONMENT_RECORD"),
  () => !hasBothEnvironmentRelates(),
);

// Validate selected relationship type valid
addToValidateCallback(
  getFormName(),
  "relationship_type",
  "enum",
  false,
  SUGAR.language.get(module, "LBL_RELATIONSHIP_PREFIX_ERROR"),
  () => {
    if (
      !getFieldElement("stic_organizational_environment_accounts_name") ||
      !getFieldElement("stic_organizational_environment_contacts_name")
    ) {
      return true;
    }
    const key = getFieldValue("relationship_type");
    if (!key) return true;

    // With both relates filled there is no single environment to match a prefix against:
    // the only-one error already reports the real problem.
    return (
      hasBothEnvironmentRelates() ||
      key.startsWith(`${getActiveEnvironmentType()}_`)
    );
  },
);

for (const date of ["start_date", "end_date"]) {
  addToValidateCallback(
    getFormName(),
    date,
    "date",
    false,
    SUGAR.language.get(module, `LBL_${date.toUpperCase()}_ERROR`),
    () => checkStartAndEndDatesCoherence("start_date", "end_date"),
  );
}

// Fields data
const environmentFields = {
  environmentAccount: {
    id: "stic_organizational_environment_accountsaccounts_ida",
    name: "stic_organizational_environment_accounts_name",
    type: "accounts",
  },
  environmentContact: {
    id: "stic_organizational_environment_contactscontacts_ida",
    name: "stic_organizational_environment_contacts_name",
    type: "contacts",
  },
};

let relationshipTypeOptions = null;

// Find a field element
const getFieldElement = (fieldId) =>
  document.forms[getFormName()]?.querySelector(`#${fieldId}`) ?? null;

// A relate is selected when either its hidden ID or visible name has a value.
const hasRelateValue = ({ id, name }) =>
  Boolean(getFieldValue(id) || getFieldValue(name));

// Validation reads a relate by its hidden ID: that is the value the server saves, and it proves
// a record was really selected, while the name input accepts free text.
// During inline edit (detail|list) the hidden ID is not rendered, so there we read the name instead.
const hasEnvironmentRelate = ({ id, name }) => {
  const isInlineEdit = ["detail", "list"].includes(viewType());
  if (isInlineEdit) {
    return Boolean(getFieldValue(name));
  }
  return Boolean(getFieldValue(id));
};

// True while both relates are filled, which the only-one rule rejects at save time.
const hasBothEnvironmentRelates = () =>
  hasRelateValue(environmentFields.environmentAccount) &&
  hasRelateValue(environmentFields.environmentContact);

// Identify which relationship-type prefix belongs to the selected relate. With none or both relates
// filled there is no single environment, so no prefix applies and every option stays visible.
const getActiveEnvironmentType = () => {
  const selected = [
    environmentFields.environmentAccount,
    environmentFields.environmentContact,
  ].filter(hasRelateValue);

  return selected.length === 1 ? selected[0].type : "";
};

// Show options for the active relate; with no single relate selected, show every option.
const filterRelationshipTypeOptions = (type, clearSelection = false) => {
  const select = getFieldElement("relationship_type");
  if (!select) return;

  relationshipTypeOptions ??= [...select.options].map((o) => o.cloneNode(true));

  const selected = clearSelection ? "" : select.value;

  select.replaceChildren(
    ...relationshipTypeOptions
      .filter(
        (option) =>
          !option.value || !type || option.value.startsWith(`${type}_`),
      )
      .map((option) => option.cloneNode(true)),
  );
  select.value = selected;
};

// Refresh the relationship-type options. The opposite relate is left untouched: exclusivity is
// reported by the only-one validation at save time instead of clearing what the user just filled.
const syncEnvironmentRelates = (clearSelection = false) => {
  filterRelationshipTypeOptions(getActiveEnvironmentType(), clearSelection);
};

// Handle changes from either relate input, including manual deletion of its name.
const onEnvironmentRelateChange = (field, isNameInput = false) => {
  // Only the name input owns this rule: the popup writes the hidden ID first,
  // so clearing it here would drop the ID just returned by the popup.
  if (isNameInput && !getFieldValue(field.name)) {
    const idInput = getFieldElement(field.id);
    if (idInput) idInput.value = "";
  }

  // Keep the relationship type options in sync; the opposite relate stays as it is.
  syncEnvironmentRelates(true);
};

// Register change handlers on each visible relate name and hidden foreign key.
function initOEEditView() {
  for (const field of [
    environmentFields.environmentAccount,
    environmentFields.environmentContact,
  ]) {
    for (const fieldId of [field.id, field.name]) {
      const element = getFieldElement(fieldId);
      if (!element) continue;

      const handleChange = () =>
        onEnvironmentRelateChange(field, fieldId === field.name);
      YAHOO.util.Event.addListener(element, "change", handleChange);
    }
  }

  syncEnvironmentRelates();
}

// The relate that must not be filled should not look editable and should not respond to double clicks.
const hideBlockedRelatePencil = () => {
  const [accountField, contactField] = Object.values(environmentFields).map(
    ({ name }) => name,
  );

  const editableRelateFields = document.querySelectorAll(
    `[field="${accountField}"], [field="${contactField}"]`,
  );

  for (const editableRelateField of editableRelateFields) {
    const editableFieldParentScope =
      editableRelateField.closest("tr") ?? document;

    const otherFieldType =
      editableRelateField.getAttribute("field") === accountField
        ? contactField
        : accountField;

    const otherFieldElement = editableFieldParentScope.querySelector(
      `[field="${otherFieldType}"]`,
    );

    // Hide the pencil icon if the other field has a value and this one is empty.
    if (
      otherFieldElement &&
      !editableRelateField.textContent.trim() &&
      otherFieldElement.textContent.trim()
    ) {
      editableRelateField.classList.add("non-editable");
      editableRelateField.classList.remove("inlineEdit");
      editableRelateField.style.cursor = "default";
      editableRelateField.querySelector(".inlineEditIcon")?.remove();
      $(editableRelateField).off("dblclick");
    }
  }
};

hideBlockedRelatePencil();

/* VIEWS CUSTOM CODE */
switch (viewType()) {
  case "edit":
  case "quickcreate":
  case "popup":
    setAutofill(["name"]);
    initOEEditView();
    break;
  case "detail":
  case "list":
    hideBlockedRelatePencil();
    break;
  default:
    break;
}
