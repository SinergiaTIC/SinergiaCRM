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

const ENVIRONMENT_RELATES = [
  environmentFields.environmentAccount,
  environmentFields.environmentContact,
];

let relationshipTypeOptions = null;

// Find a field element
const getFieldElement = (fieldId) =>
  document.forms[getFormName()]?.querySelector(`#${fieldId}`) ?? null;

// A relate is selected when either its hidden ID or visible name has a value.
const hasRelateValue = ({ id, name }) =>
  Boolean(getFieldValue(id) || getFieldValue(name));

// Check if an environment relate has a value.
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
  const selected = ENVIRONMENT_RELATES.filter(hasRelateValue);

  return selected.length === 1 ? selected[0].type : "";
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

// Only one environment record allowed at a time: selecting one relate clears and disables the
// other, so this save-time rule is only a safety net for records that already hold both.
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

// Rebuild the relationship-type options to match the relate that stays filled.
const updateRelationshipTypeOptions = (clearSelection = false) => {
  const select = getFieldElement("relationship_type");
  if (!select) return;

  const type = getActiveEnvironmentType();

  relationshipTypeOptions ??= [...select.options].map((option) => option.cloneNode(true));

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

// Clear both the visible name and hidden foreign key for a relate field.
const clearRelateField = ({ id, name }) => {
  for (const fieldId of [id, name]) {
    const element = getFieldElement(fieldId);
    if (element) element.value = "";
  }
};

// Enable or disable every control that lets the user pick a record for a relate field
const setRelateDisabled = ({ name }, disabled) => {
  const element = getFieldElement(name);
  if (element) element.disabled = disabled;
};

// Only one environment relate can be selected: filling one clears and disables the other
const clearAndDisableOtherRelateField = (field) => {
  const isEnvironmentAccount = field === environmentFields.environmentAccount;
  const other = isEnvironmentAccount
    ? environmentFields.environmentContact
    : environmentFields.environmentAccount;

  // If the current field has a value, clear and disable the other relate field.
  if (hasRelateValue(field)) {
    clearRelateField(other);
    setRelateDisabled(field, false);
    setRelateDisabled(other, true);
  } else {
    setRelateDisabled(other, false);
  }
};

// Handle changes from either relate input Id or name.
const onEnvironmentRelateChange = (field, changedElement) => {
  const isNameInput = changedElement.id === field.name;

  // If the name input is cleared, also clear the hidden ID input.
  if (isNameInput && !getFieldValue(field.name)) {
    const idInput = getFieldElement(field.id);
    if (idInput) idInput.value = "";
  }

  clearAndDisableOtherRelateField(field);

  updateRelationshipTypeOptions(true);
};

// Initialize the environment edit view.
// Sets up event listeners and initial state for the environment edit view.
function initOEEditView() {
  for (const field of ENVIRONMENT_RELATES) {
    for (const fieldId of [field.id, field.name]) {
      const element = getFieldElement(fieldId);
      if (!element) continue;

      const handleChange = () =>
        onEnvironmentRelateChange(field, element);
      YAHOO.util.Event.addListener(element, "change", handleChange);
    }
  }

  const filled = ENVIRONMENT_RELATES.find(hasRelateValue);
  if (filled) clearAndDisableOtherRelateField(filled);

  updateRelationshipTypeOptions();
}

// En detail and list views, hide visually the pencil icon for relates that should not be filled.
const hideBlockedRelatePencil = () => {
  const relateNames = Object.values(environmentFields).map(({ name }) => name);

  const editableRelateFields = document.querySelectorAll(
    relateNames.map((name) => `[field="${name}"]`).join(", "),
  );

  for (const editableRelateField of editableRelateFields) {
    const rowScope = editableRelateField.closest("tr") ?? document;

    const otherFieldName = relateNames.find(
      (name) => name !== editableRelateField.getAttribute("field"),
    );

    const otherFieldElement = rowScope.querySelector(
      `[field="${otherFieldName}"]`,
    );

    const isEmptyRelate = !editableRelateField.textContent.trim();
    const isOtherFilled = Boolean(otherFieldElement?.textContent.trim());

    // Hide the pencil icon if the other field has a value and this one is empty.
    if (isEmptyRelate && isOtherFilled) {
      editableRelateField.classList.add("non-editable");
      editableRelateField.classList.remove("inlineEdit");
      editableRelateField.style.cursor = "default";
      editableRelateField.querySelector(".inlineEditIcon")?.remove();
      $(editableRelateField).off("dblclick");
    }
  }
};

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
