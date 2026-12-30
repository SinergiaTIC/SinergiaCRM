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

/**
 * DataBlock: {
 *   id, name, text, editable_text, module, required,
 *   fields: [{ name, label, required, required_in_form, type, type_in_form, subtype_in_form, 
 *               show_in_form, value_type, value, value_text }],
 *    duplicate_detections: [{fields: [<field_name>], on_duplicate}],
 *  }
 */
class stic_AwfDataBlock {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      id: utils.newId("awfdb"), // Data Block ID
      name: "",                 // Internal name (UI identifier) of the Data Block
      text: "",                 // Text to display for the Data Block
      editable_text: true,      // Indicates if the text can be modified
      module: "",               // Module name
      required: false,          // Indicates if it is required (internal, cannot be deleted)
      fields: [],               // Fields of the Data Block
      relationships: [],        // Block-to-block relationships [{ name, related_datablock_id }]
      duplicate_detections: [], // Duplicate detection definition
      is_document_block: false, // Indicates if it is a Document block (auto-configured)
      save_action_id: "",       // ID of the data block save action
      min_instances: 1,         // Minimum required instances (0 = optional)
      max_instances: 1,         // Maximum allowed instances (1 = simple, >1 or null = repeatable, null = no limit)
      group_title: '',          // Visual title for the repeat group
      is_custom_group_title: false, // Flag to track manual title overrides
      group_root: '',           // ID of the immediate parent block (List Adjacency)
      element_singular_name: '', // Singular label for group instances
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.fields = (data.fields || this.fields).map(d => new stic_AwfField(d));
    this.duplicate_detections = (data.duplicate_detections || this.duplicate_detections).map(d => new stic_AwfDuplicateDetection(d));

    if (this.duplicate_detections.length == 0) {
      this.duplicate_detections.push(new stic_AwfDuplicateDetection());
    }
  }

  get isUnlinked() { return !this.module; }

  get is_repeatable() { return this.max_instances === null || parseInt(this.max_instances, 10) > 1;}

  get is_optional() { return parseInt(this.min_instances, 10) === 0; }

  get is_root() { return !this.group_root || this.group_root === ''; }

  get is_child() { return !this.is_root; }

  /**
   * Returns all group roots this block was explicitly removed from.
   * Legacy single-id values are normalized to an array.
   * @returns {string[]}
   */
  getGroupExclusions() {
    const v = this.group_excluded_from;
    if (Array.isArray(v)) return v.filter(x => typeof x === 'string' && x !== '');
    if (typeof v === 'string' && v !== '') return [v];
    return [];
  }

  /**
   * Marks this block as excluded from the given group root (idempotent).
   * @param {string} groupRootId
   */
  addGroupExclusion(groupRootId) {
    if (!groupRootId) return;
    const list = this.getGroupExclusions();
    if (!list.includes(groupRootId)) list.push(groupRootId);
    this.group_excluded_from = list;
    delete this.group_excluded; // Clean up legacy boolean if present
  }

  /**
   * Clears this block's exclusion for one group root (it is (re-)joining it),
   * keeping the exclusions of OTHER groups.
   * @param {string} groupRootId
   */
  removeGroupExclusion(groupRootId) {
    if (!groupRootId) return;
    this.group_excluded_from = this.getGroupExclusions().filter(x => x !== groupRootId);
  }

  /** Clears ALL exclusions (the block becomes a free/uncategorized block again). */
  clearGroupExclusions() {
    delete this.group_excluded_from;
    delete this.group_excluded;
  }

  /** Removes only the legacy boolean exclusion flag (the exclusion set is kept). */
  clearLegacyGroupExcluded() {
    delete this.group_excluded;
  }

  /**
   * Whether this block was explicitly removed from the given group root.
   * @param {string} groupRootId
   */
  isExcludedFromGroup(groupRootId) {
    return !!groupRootId && this.getGroupExclusions().includes(groupRootId);
  }

  get custom_group_title() { return this.group_title; }
  set custom_group_title(value) {
    this.is_custom_group_title = true;
    this.group_title = value
  }

  getValidationErrors(allDataBlocks = []) {
    let errors = [];

    // Internal Name validation (if needed)
    if ((this.name ?? "").trim() == '') {
      errors.push(utils.translate('LBL_ERROR_DATABLOCK_NAME'));
    }

    // Title validation
    if ((this.text ?? "").trim() == '') {
      errors.push(utils.translate('LBL_ERROR_DATABLOCK_TITLE'));
    }

    // Fields validation
    if (this.fields && this.fields.length > 0) {
      this.fields.forEach((field, index) => {
        const fieldErrors = field.getValidationErrors();
        if (fieldErrors.length > 0) {
          const fieldName = field.label ? `"${utils.fromFieldLabelText(field.label)}"` : `(${field.text_original})`;
          fieldErrors.forEach(err => {
            errors.push(`${utils.translate('LBL_FIELD')} ${fieldName}: ${err}`);
          });
        }
      });
    }

    // Surface group state invalidated by later edits.
    if (Array.isArray(allDataBlocks) && allDataBlocks.length > 0) {
      if (this.is_repeatable) {
        const reason = this.getRepeatableDisabledReason(allDataBlocks);
        if (reason) errors.push(utils.translate(reason));
      }
      if (this.is_optional) {
        const reason = this.getOptionalDisabledReason(allDataBlocks);
        if (reason) errors.push(utils.translate(reason));
      }
    }

    // Payment validation for PC blocks with a payment_method field (whitelist + structural checks)
    if ((this.fields || []).some(f => f.name === 'payment_method')) {
      this.getPaymentValidationErrors(allDataBlocks).forEach(e => errors.push(e));
    }

    return errors;
  }

  /**
   * Whether this block or any of its group ancestors is repeatable.
   * Payment routing is structurally forbidden inside repeatable hierarchies (external
   * gateways cannot handle multiple redirects in one submission).
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {boolean}
   */
  isInsideRepeatableHierarchy(allDataBlocks = []) {
    if (this.is_repeatable) return true;
    let current = this.getParentBlock(allDataBlocks);
    const seen = new Set([this.id]);
    while (current && !seen.has(current.id)) {
      seen.add(current.id);
      if (current.is_repeatable) return true;
      current = current.getParentBlock(allDataBlocks);
    }
    return false;
  }

  /**
   * The payment_method field of this block, or null.
   * @returns {?stic_AwfField}
   */
  getPaymentMethodField() {
    return (this.fields || []).find(f => f.name === 'payment_method') || null;
  }

  /**
   * Whether this block configures at least one GATEWAY-type payment
   * method (card/bizum/paypal/stripe/ceca_card or prefixed variants — mirrors the PHP
   * $strategyMap). Offline types (transfer, cash, direct_debit...) never trigger routing.
   * For fixed-value fields the configured value is the configured type.
   * @returns {boolean}
   */
  hasGatewayTypeMethods() {
    const field = this.getPaymentMethodField();
    if (!field) return false;
    if (field.type_field === 'fixed' || field.value_type === 'fixed') {
      return stic_AwfConfiguration.isGatewayTypeMethod((field.value ?? '') + '');
    }
    return (field.value_options || []).some(o => o.is_visible && stic_AwfConfiguration.isGatewayTypeMethod((o.value ?? '') + ''));
  }

  /**
   * The PLATFORM ACTIONS this block requires — one entry per external
   * platform with AVAILABLE methods configured (visible options ∩ whitelist). Offline methods
   * need no action: the SaveRecord action stores the Payment Commitment (classic behavior).
   * @returns {Array<{platform: {key, name, prefixes}, methods: {value, text}[]}>}
   */
  getPlatformCoverage() {
    const field = this.getPaymentMethodField();
    if (!field) return [];
    if (typeof STIC === 'undefined' || !STIC.paymentMethodsAvailability) return [];
    const availability = STIC.paymentMethodsAvailability;
    const methods = (field.type_field === 'fixed' || field.value_type === 'fixed')
      ? [{ value: (field.value ?? '') + '', text: (field.value_text ?? '') + '' }]
      : (field.value_options || []).filter(o => o.is_visible).map(o => ({ value: (o.value ?? '') + '', text: (o.text ?? '') + '' }));
    const byPlatform = {};
    methods.forEach(({ value: method, text: methodText }) => {
      if (method === '') return; // empty placeholder: no action
      if (!availability.availableMethods.includes(method)) return; // only AVAILABLE methods
      const platform = stic_AwfConfiguration.platformForMethod(method);
      if (!platform) return; // offline: no action
      const entry = byPlatform[platform.key] || { platform: platform, methods: [] };
      entry.methods.push({ value: method, text: methodText });
      byPlatform[platform.key] = entry;
    });
    return Object.values(byPlatform);
  }

  /**
   * Payment validation errors for this block (whitelist + structural checks).
   * Applies to every PC block with a payment_method field, regardless of routing (the
   * published form filters unavailable options for all of them).
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {string[]}
   */
  getPaymentValidationErrors(allDataBlocks = []) {
    const errors = [];
    const paymentField = this.getPaymentMethodField();
    if (!paymentField) return errors;

    if (this.hasGatewayTypeMethods() && this.isInsideRepeatableHierarchy(allDataBlocks)) {
      errors.push(utils.translate('LBL_PAYMENT_ROUTING_REPEATABLE_ANCESTOR'));
    }

    // Whitelist unavailable (e.g. DetailView context): fail open
    if (typeof STIC === 'undefined' || !STIC.paymentMethodsAvailability) {
      return errors;
    }
    const availability = STIC.paymentMethodsAvailability;

    if (paymentField.type_field === 'fixed' || paymentField.value_type === 'fixed') {
      // Server field or form field with a fixed configured value: the configured value must
      // be within the whitelist (mirrors ResponseHandler::validatePaymentRouting)
      const value = (paymentField.value ?? '') + '';
      if (value === '' || !availability.availableMethods.includes(value)) {
        errors.push(utils.translate('LBL_ERROR_PAYMENT_METHOD_UNAVAILABLE'));
      }
      return errors;
    }

    const hasAllowed = (paymentField.value_options || []).some(o => o.is_visible && availability.availableMethods.includes((o.value ?? '') + ''));
    if (!hasAllowed) {
      errors.push(utils.translate('LBL_ERROR_PAYMENT_METHOD_UNAVAILABLE'));
    }
    return errors;
  }

  isValid(allDataBlocks = []) {
    return this.getValidationErrors(allDataBlocks).length === 0;
  }

  /**
   * Gets the module information of the current DataBlock
   * @returns {object} ModuleInformation 
   * ModuleInformation: [name, text, textSingular, inStudio, icon, fields:[FieldInformation], relationships:[RelationshipInformation]]
   *   FieldInformation: { name, text, type, required, options, inViews }
   *   RelationshipInformation: { name, text, module_orig, field_orig, relationship, module_dest }
   */
  getModuleInformation() {
    return utils.getModuleInformation(this.module);
  }

  /**
   * Gets the complete field name in HTML for a given field
   * Ex: "MyBlock.my_field" or "_detached.MyBlock.my_field"
   * @param {stic_AwfField} field
   * @returns {string}
   */
  getFieldInputName(field) {
    const prefix = field.type_field === 'unlinked' ? '_detached.' : '';
    return `${prefix}${this.name}.${field.name}`;
  }

  /**
   * Gets the instance-aware field input name for repeatable blocks.
   * For non-repeatable blocks, delegates to getFieldInputName.
   * @param {stic_AwfField} field
   * @param {number|null} index Instance index
   * @returns {string}
   */
  getFieldInputNameForInstance(field, index) {
    if (index === null || index === undefined) {
      return this.getFieldInputName(field);
    }
    const prefix = field.type_field === 'unlinked' ? '_detached.' : '';
    return `${prefix}${this.name}[${index}].${field.name}`;
  }

  /**
   * Returns direct children of this group root.
   * @param {stic_AwfDataBlock[]} dataBlocks
   * @returns {stic_AwfDataBlock[]}
   */
  getChildren(dataBlocks) {
    return dataBlocks.filter(b => b.group_root === this.id);
  }

  /**
   * Gets the text to show in the description of this DataBlock
   * @returns {string}
   */
  getTextDescription() {
    if (this.module) {
      return `${utils.translateForFieldLabel('LBL_DATABLOCK_MODULE')} ${this.getModuleInformation()?.text ?? ''} - ${utils.translateForFieldLabel('LBL_DATABLOCK_INTERNAL_NAME')} ${this.name}`;
    }
    return `${utils.translate('LBL_RELATIONSHIP_NO_MODULE_RELATED')} - ${utils.translateForFieldLabel('LBL_DATABLOCK_INTERNAL_NAME')} ${this.name}`;
  }

  getModuleText() {
    if (this.module) {
      return this.getModuleInformation()?.text ?? '';
    }
    return '';
  }

  /**
   * Gets all fields available to be setted in this DataBlock
   * @returns {array} FieldInformation
   * FieldInformation: { name, text, type, required, options, inViews }
   */
  getAvailableFieldsInformation() {
    let allFieldsInfo = this.getModuleInformation()?.fields;
    if (!allFieldsInfo) {
      return [];
    }
    // FieldInformation: { name, text, type, required, options, inViews }

    let availableFields = Object.values(allFieldsInfo).filter(fi => !this.fields.some(f => f.name == fi.name) );
    availableFields.unshift({name:'', text:'', type:'', required:false, options:[], inViews:true });
    return availableFields;
  }

  /**
   * Add a Field to the DataBlock, from a FieldInformation (the summarized field definition in vardefs)
   * @param {object} moduleField: FieldInformation
   * @returns {stic_AwfField} the field added to DataBlock
   * FieldInformation: { name, text, type, required, default, options, inViews }
   */
  addFieldFromModuleField(moduleField) {
    // FieldInformation: { name, text, type, required, default, options, inViews }

    let field = this.fields.find((f) => f.name === moduleField.name);
    if (!field) {
      field = new stic_AwfField();
      let type_field = 'form';
      if (moduleField.required && moduleField.default != null && moduleField.default != '') {
        type_field = 'fixed';
      }
      field.updateWithFieldInformation(moduleField, type_field);
      field.setValueOptions(utils.getFieldOptions(moduleField));
      field.syncAutomaticValidators();

      field = this.addField(field);
    }
    // Update field info
    field.required = moduleField.required;

    return field;
  }

  /**
   * Add a Field with DuplicateDetection to the DataBlock, from a FieldInformation (the summarized field definition in vardefs)
   * @param {object} moduleField FieldInformation
   * @returns {stic_AwfField} the field added to DataBlock
   * FieldInformation: { name, text, type, required, options, inViews }
   */
  addDuplicateDetectionFromModuleField(moduleField) {
    let field = this.addFieldFromModuleField(moduleField);
    field.required_in_form = true;
    
    if (!this.duplicate_detections[0].fields.find(f => f === field.name)) {
      this.duplicate_detections[0].fields.push(field.name);
    }

    return field;
  }

  addField(field) {
    let newField = new stic_AwfField(field);

    // Enforce automatic validators synchronization when the field is added programmatically
    newField.syncAutomaticValidators();

    if (newField.type_field == 'fixed') {
      this.fields.unshift(newField);
    }
    else {
      this.fields.push(newField);
    }

    return newField;
  }

  deleteField(fieldName) {
    const index = this.fields.findIndex(f => f.name == fieldName);
    if (index !== -1) {
      this.fields.splice(index, 1);
    }
  }

  updateField(oldName, newField) {
    const index = this.fields.findIndex(f => f.name === oldName);
    
    if (index == -1) {
      return this.addField(newField);
    } else {
      this.fields[index] = newField;
      return newField;
    }
  }

  /**
   * Checks current DataBlock
   */
  checkDataBlock(){
    this.checkDuplicateDetectionFields();
  }

  /**
   * Checks current DataBlock with DuplicateDetection directives
   */
  checkDuplicateDetectionFields(){
    this.duplicate_detections[0].fields.forEach(d => {
      if (!this.fields.find(f => f.name === d)) {
        let field = this.addFieldFromModuleField(this.getModuleInformation().fields[d]);
        field.required_in_form = true;
      }
    });
  }

  /**
   * Gets a suggested name for a new Field for this DataBlock
   * @param {*} fieldName The fieldName 
   * @returns {string} The suggested text for a new DataBlock
   */
  suggestFieldName(fieldName) {
    let index = 0;
    let name = fieldName;
    while(this.fields.some((f) => f.name === name)) {
      index++;
      name = `${fieldName}${index}`;
    }
    return name;
  }

  fixFieldName(field) {
    let index = 0;
    let originalName = field.name;

    while(this.fields.filter((f) => f.name === field.name).length > 1) {
      index++;
      field.name = `${originalName}${index}`;
    }
    return field.name;
  }

  addRelationship(relName, relatedBlockId, relationshipType = 'many-to-many') {
    // Prevent exact duplicates (same name + same block)
    if (this.relationships.some(r => r.name === relName && r.related_datablock_id === relatedBlockId)) return false;
    this.relationships.push({ name: relName, related_datablock_id: relatedBlockId });
    return true;
  }

  removeRelationship(relName, relatedBlockId = null) {
    if (relatedBlockId) {
      this.relationships = this.relationships.filter(r => !(r.name === relName && r.related_datablock_id === relatedBlockId));
    } else {
      this.relationships = this.relationships.filter(r => r.name !== relName);
    }
  }

  /**
   * Whether this block has at least one VISIBLE form field. This is used for
   * optional/repeatable eligibility; hidden inputs still count for layout
   * persistence through hasRenderableInputs().
   */
  hasVisibleFormFields() {
    return (this.fields || []).some(f => f.type_field !== 'fixed' && f.type_in_form !== 'hidden');
  }

  /**
   * Whether this block has at least one input to emit. Hidden fields count
   * because they still carry submitted values; FIXED fields do not because
   * they are resolved from the form configuration.
   */
  hasRenderableInputs() {
    return (this.fields || []).some(f => f.type_field !== 'fixed');
  }

  /**
   * Whether the whole DEPENDENCY TREE — this block plus every block that would
   * live in its group: its current members (group_root chain) AND its
   * relational dependents (the ones auto-adoption would pull in) — has at
   * least one VISIBLE form field. Optional/Repeatable are only offered when
   * something in the group renders an input: N instances of a group that
   * draws nothing are indistinguishable, and an optional group that renders
   * no input could never be activated by filling a field.
   */
  hasVisibleFormFieldsInTree(allDataBlocks) {
    if (this.hasVisibleFormFields()) return true;
    const tree = [...this.getDescendants(allDataBlocks), ...this.getRelationalDescendants(allDataBlocks)];
    return tree.some(b => b.hasVisibleFormFields());
  }

  /**
   * Whether the whole DEPENDENCY TREE has at least one field of ANY kind
   * (including FIXED/hidden/server-only fields). A block whose fields are all
   * server-resolved draws no input but still carries data (a fixed event, a
   * relation to the answer): it can legitimately be OPTIONAL so the form offers
   * a switch ("include registration to the assembly") that, when on, persists
   * the server-side record. Never repeatable: N instances of an input-less
   * group would be indistinguishable.
   */
  hasAnyFieldsInTree(allDataBlocks) {
    if ((this.fields || []).length > 0) return true;
    const tree = [...this.getDescendants(allDataBlocks), ...this.getRelationalDescendants(allDataBlocks)];
    return tree.some(b => (b.fields || []).length > 0);
  }


  /**
   * Checks whether the 'other' block is currently in this block's group tree
   * OR will be auto-adopted into this group tree when this block becomes a group head.
   * @param {stic_AwfDataBlock} other 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {boolean}
   */
  isOrWillBeInGroup(other, allDataBlocks) {
    if (!other || other.id === this.id) return true;

    // Already inside this group hierarchy
    if (other.group_root === this.id || this.isDescendant(other.id, allDataBlocks)) {
      return true;
    }

    // An ancestor in the group_root chain cannot be adopted as a child
    if (this.hasAncestor(other, allDataBlocks) || other.isDescendant(this.id, allDataBlocks)) {
      return false;
    }

    // Must be relationally dependent on this block (direct child or transitive descendant)
    const isDependent = other.isRelationalChild(this.id, allDataBlocks) ||
      this.getRelationalDescendants(allDataBlocks).some(d => d.id === other.id);

    if (!isDependent) {
      return false;
    }

    // Can 'other' be auto-adopted by this block?
    // It can be adopted if it is an orphan (is_root), OR if this block is a subgroup
    // and 'other' belongs to the same parent group (it will be reparented).
    const parentGroupRoot = (this.group_root && this.group_root !== this.id) ? this.group_root : null;
    const isOrphan = other.is_root;
    const isSameGroupChild = parentGroupRoot && other.group_root === parentGroupRoot && other.id !== this.id;

    if (!isOrphan && !isSameGroupChild) {
      // 'other' already belongs to a different external group, cannot be adopted!
      return false;
    }

    // A sibling in the same parent group is already instance-scoped with this
    // block: it is not a candidate to adopt, so no depth check applies here.
    if (isSameGroupChild) return true;

    // A repeatable orphan head joining this group must respect the repeatable
    // depth rule; optional heads nest freely.
    if ((other.is_repeatable || other.is_optional)
        && !globalThis.stic_AwfGroupPolicy.canAdoptHead(other, this, allDataBlocks)) return false;

    return true;
  }

  /**
   * Returns the translation key explaining why this block cannot be optional, or null if allowed.
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {string|null}
   */
  getOptionalDisabledReason(allDataBlocks) {

    // System required blocks cannot be optional
    if (this.required) return 'LBL_ERROR_DATABLOCK_OPTIONAL_REQUIRED'; 

    // Must have at least one field in tree (visible or server-data)
    if (!this.hasVisibleFormFieldsInTree(allDataBlocks) && !this.hasAnyFieldsInTree(allDataBlocks)) 
        return 'LBL_ERROR_DATABLOCK_OPTIONAL_NO_FIELDS';

    // An external block with a mandatory FK to this block keeps it mandatory.
    const hasExternalMandatoryDependent = globalThis.stic_AwfGroupPolicy.externalIncoming(this, allDataBlocks, true);
    if (hasExternalMandatoryDependent) return 'LBL_ERROR_DATABLOCK_OPTIONAL_MANDATORY_RELATION';

    // Can be optional
    return null;
  }

  getOptionalDisabledReasonTranslated(allDataBlocks) {
    const reason = this.getOptionalDisabledReason(allDataBlocks);
    return reason ? utils.translate(reason) : null;
  }

  canBeOptional(allDataBlocks) {
    return this.getOptionalDisabledReason(allDataBlocks) === null;
  }

  countRepeatableLevel(allDataBlocks) {
    // Repeatable ANCESTORS (single chain upward: at most one parent per level)
    let repeatableAncestors = 0;
    let currentParentId = this.group_root;
    const visited = new Set([this.id]);

    while (currentParentId) {
      if (visited.has(currentParentId)) break; // Prevent infinite loop in malformed data
      visited.add(currentParentId);

      const parentBlock = allDataBlocks.find(b => b.id === currentParentId);
      if (!parentBlock) break;

      if (parentBlock.is_repeatable) repeatableAncestors++;

      currentParentId = parentBlock.group_root;
    }

    // Count this block plus its deepest repeatable descendant chain.
    // Parallel branches are independent, not additive.
    return repeatableAncestors + 1 + this.longestRepeatableDescendantChain(allDataBlocks);
  }

  /**
   * Deepest chain of repeatable descendants through this block's group tree
   * (children by group_root). Each repeatable child adds one level; a path is
   * followed to its deepest repeatable node. Cycle-safe.
   * @returns {number}
   */
  longestRepeatableDescendantChain(allDataBlocks, seen = new Set()) {
    let best = 0;
    for (const child of allDataBlocks) {
      if (child.id === this.id || child.group_root !== this.id) continue;
      if (seen.has(child.id)) continue;
      seen.add(child.id);
      const chain = (child.is_repeatable ? 1 : 0) + child.longestRepeatableDescendantChain(allDataBlocks, seen);
      if (chain > best) best = chain;
      seen.delete(child.id);
    }
    return best;
  }

  /**
   * Returns the translation key explaining why this block cannot be repeatable, or null if allowed.
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {string|null}
   */
  getRepeatableDisabledReason(allDataBlocks) {
    // Whole dependency tree renders NO visible form field cannot be repeatable
    if (!this.hasVisibleFormFieldsInTree(allDataBlocks)) return 'LBL_ERROR_DATABLOCK_REPEATABLE_NO_VISIBLE_FIELDS';

    // Cannot repeat if an independent external block points to this block via FK
    const hasExternalIncomingFk = globalThis.stic_AwfGroupPolicy.externalIncoming(this, allDataBlocks, false);
    if (hasExternalIncomingFk) return 'LBL_ERROR_DATABLOCK_REPEATABLE_HAS_DEPENDENTS';

    // Depth-2 rule: adding this block as repeatable must keep the branch ≤ 2
    if (this.countRepeatableLevel(allDataBlocks) > 2) return 'LBL_ERROR_DATABLOCK_REPEATABLE_MAX_DEPTH'; 

    // can be repeatable
    return null;
  }

  getRepeatableDisabledReasonTranslated(allDataBlocks) {
    const reason = this.getRepeatableDisabledReason(allDataBlocks);
    return reason ? utils.translate(reason) : null;
  }

  canBeRepeatable(allDataBlocks) {
    return this.getRepeatableDisabledReason(allDataBlocks) === null;
  }

  /**
   * Checks if the given candidate ID is a descendant of this block.
   * @param {string} candidateId 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {boolean}
   */
  isDescendant(candidateId, allDataBlocks) {
    const queue = [this.id];
    const visited = new Set();

    while (queue.length > 0) {
      const currentId = queue.shift();
      if (visited.has(currentId)) continue;
      visited.add(currentId);

      const children = allDataBlocks.filter(b => b.group_root === currentId);
      for (const child of children) {
        if (child.id === candidateId) return true;
        queue.push(child.id);
      }
    }

    return false;
  }  

  /**
   * Checks whether candidate is an ancestor of this block in the group_root chain.
   * Used to prevent adoption cycles (A -> B -> A) during transitive adoption.
   * @param {stic_AwfDataBlock} candidate
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {boolean}
   */
  hasAncestor(candidate, allDataBlocks) {
    let currentParentId = this.group_root;
    const visited = new Set([this.id]);

    while (currentParentId) {
      if (currentParentId === candidate.id) return true;
      if (visited.has(currentParentId)) break; // Prevent infinite loop in malformed data
      visited.add(currentParentId);

      const parentBlock = allDataBlocks.find(b => b.id === currentParentId);
      if (!parentBlock) break;
      currentParentId = parentBlock.group_root;
    }

    return false;
  }

  /**
   * Returns candidate independent blocks that can be manually added to this group.
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {stic_AwfDataBlock[]}
   */
  getAvailableCandidateChildren(allDataBlocks) {
    return (allDataBlocks || []).filter(candidate =>
      globalThis.stic_AwfGroupPolicy.canJoin(this, candidate, allDataBlocks));
  }

  /**
   * Checks if this block is a relational child of parentBlockId (depends on it via FK/relate
   * field or block-to-block relationship where this block is the N side / initiator).
   * Unified dependency check — replaces the 5 duplicated inline closures.
   * @param {string} parentId 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {boolean}
   */
  isRelationalChild(parentId, allDataBlocks) {
    if (!parentId || this.id === parentId) return false;
    const parent = allDataBlocks?.find(b => b.id === parentId);
    const nm = (name) => globalThis.stic_AwfGroupPolicy?.isNamedNM(name, this, parent) ?? false;

    // A) Has a relate/FK field pointing to parent
    if (this.fields?.some(f => f.type === 'relate' &&
        (f.value === parentId || (f.value_type === 'dataBlock' && f.value === parentId))
    )) return true;

    // B/C) Relationship entries with THIS block as initiator are dependencies
    // ONLY for 1-N/1-1; N-M partners are linked but not auto-adoptable.
    if (this.relationships?.some(r => r.related_datablock_id === parentId && r.initiator_id === this.id && !nm(r.name))) return true;
    if (parent?.relationships?.some(r => r.related_datablock_id === this.id && r.initiator_id === this.id && !nm(r.name))) return true;

    return false;
  }

  /**
   * Gets all blocks that are relationally dependent on this block (transitive FK / relate tree).
   * 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {stic_AwfDataBlock[]} Relational descendant blocks
   */
  getRelationalDescendants(allDataBlocks) {
    const descendants = [];
    const queue = [this.id];
    const visited = new Set([this.id]);

    while (queue.length > 0) {
      const currentId = queue.shift();

      allDataBlocks.forEach(candidate => {
        if (visited.has(candidate.id)) return;

        if (candidate.isRelationalChild(currentId, allDataBlocks)) {
          visited.add(candidate.id);
          descendants.push(candidate);
          queue.push(candidate.id);
        }
      });
    }

    return descendants;
  }

  /**
   * Gets all descendants while stopping malformed cycles.
   * @param {stic_AwfDataBlock[]} allBlocks 
   * @param {Set<string>} visited 
   * @returns {stic_AwfDataBlock[]}
   */
  getDescendants(allBlocks, visited = new Set()) {
    if (visited.has(this.id)) return [];
    visited.add(this.id);

    let descendants = [];
    const children = this.getChildren(allBlocks);

    children.forEach(child => {
      descendants.push(child);
      descendants.push(...child.getDescendants(allBlocks, visited));
    });

    return descendants;
  }

  /**
   * Returns the nearest ancestor (or self) that actually holds group cardinality (optional or repeatable).
   * @param {stic_AwfDataBlock[]} dataBlocks 
   * @returns {stic_AwfDataBlock|null}
   */
  getGroupHeadBlock(dataBlocks) {
    if (this.is_repeatable || this.is_optional) return this;
    let current = this.getParentBlock(dataBlocks);
    while (current) {
      if (current.is_repeatable || current.is_optional) {
        return current;
      }
      current = current.getParentBlock(dataBlocks);
    }
    return null;
  }

  /**
   * Returns the immediate parent block this block belongs to (the block that this.group_root
   * points to). With flat groups this is the group root; with nested subgroups it is the
   * subgroup head directly above this block.
   * @param {stic_AwfDataBlock[]} dataBlocks
   * @returns {stic_AwfDataBlock|null}
   */
  getParentBlock(dataBlocks) {
    if (!this.group_root) return null;
    return dataBlocks.find(b => b.id === this.group_root) || null;
  }

  /**
   * Returns the nesting depth of this block inside the group hierarchy.
   * 0 = top-level (visual group root), 1 = direct child, 2 = grandchild, etc.
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {number}
   */
  getDepth(allDataBlocks) {
    let depth = 0;
    let current = this;
    const visited = new Set([this.id]);

    while (current && current.group_root) {
      if (visited.has(current.group_root)) break; // Cycle guard for malformed data
      visited.add(current.group_root);

      const parent = allDataBlocks.find(b => b.id === current.group_root);
      if (!parent) break;

      depth++;
      current = parent;
    }

    return depth;
  }

  /**
   * Gets group member blocks sorted hierarchically (Top-Down BFS)
   * starting from the group root block.
   * 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {stic_AwfDataBlock[]} Array of sorted member blocks
   */
  getGroupMembersSorted(allDataBlocks) {
    if (!allDataBlocks || !Array.isArray(allDataBlocks)) return [];

    // Members of THIS block's group: blocks whose group_root points to this block
    const memberBlocks = allDataBlocks.filter(b => b.group_root === this.id && b.id !== this.id);

    if (memberBlocks.length <= 1) {
      return memberBlocks;
    }

    // Calculate hierarchical depth (BFS) relative to this block
    const depthMap = new Map();
    depthMap.set(this.id, 0);

    const queue = [this.id];
    const visited = new Set([this.id]);

    while (queue.length > 0) {
      const parentId = queue.shift();
      const parentDepth = depthMap.get(parentId);

      allDataBlocks.forEach(candidate => {
        if (visited.has(candidate.id)) return;

        if (candidate.isRelationalChild(parentId, allDataBlocks)) {
          visited.add(candidate.id);
          depthMap.set(candidate.id, parentDepth + 1);
          queue.push(candidate.id);
        }
      });
    }

    // Sort member blocks by depth (Top-Down: closer to root first)
    return memberBlocks.sort((a, b) => {
      const depthA = depthMap.get(a.id) ?? 999;
      const depthB = depthMap.get(b.id) ?? 999;

      if (depthA !== depthB) {
        return depthA - depthB;
      }

      return allDataBlocks.indexOf(a) - allDataBlocks.indexOf(b);
    });
  }

  /**
   * Re-evaluates default group title by concatenating the root block's name 
   * and all member block names in hierarchical Top-Down order.
   * Unless the user has manually customized it.
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   */
  refreshGroupTitle(allDataBlocks) {
    if (this.is_custom_group_title) return;

    if (!this.is_root && this.group_root) {
      // If called on a child block, delegate title refresh to the root block
      const root = allDataBlocks.find(b => b.id === this.group_root);
      if (root) {
        root.refreshGroupTitle(allDataBlocks);
      }
      return;
    }

    // Get member blocks sorted hierarchically (Top-Down: Depth 1, Depth 2, etc.)
    this.group_title = globalThis.stic_AwfGroupPolicy.groupTitle(this, allDataBlocks);
  }

  /**
   * Checks if this block acts as a group head (root group or sub-group head).
   * @param {stic_AwfDataBlock[]} dataBlocks 
   * @returns {boolean}
   */
  isGroupHead(dataBlocks) {
    return this.is_repeatable || this.is_optional || this.getChildren(dataBlocks).length > 0;
  }

  /**
   * Ensures min_instances and max_instances constraints are strictly coherent:
   * - min_instances: normalized to 0 (optional) or 1 (mandatory).
   * - max_instances: null (unlimited repeatable), 1 (simple), or integer >= 2 (limited repeatable).
   */
  sanitizeRepeatableLimits() {
    // Normalize min_instances (0 o 1)
    let minVal = parseInt(this.min_instances, 10);
    if (isNaN(minVal) || minVal < 0 || minVal > 1) {
      this.min_instances = 1;
    } else {
      this.min_instances = minVal;
    }

    // Normalize max_instances
    if (this.max_instances === null || this.max_instances === '') {
      this.max_instances = null; // Unlimited repeatable (null)
      return;
    }

    let maxVal = parseInt(this.max_instances, 10);
    if (isNaN(maxVal) || maxVal <= 1) {
      this.max_instances = 1; // Any value <= 1 is converted to a simple block (1)
    } else {
      this.max_instances = maxVal; // Values >= 2 are kept as limited repeatable blocks
    }
  }

  /**
   * Gets the root DataBlock of the group to which this block belongs.
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {stic_AwfDataBlock|null}
   */
  getGroupRootBlock(allDataBlocks) {
    let current = this;
    const visited = new Set();
    while (current && current.group_root) {
      if (visited.has(current.id)) break; 
      visited.add(current.id);
      const parent = allDataBlocks.find(b => b.id === current.group_root);
      if (!parent) break;
      current = parent;
    }
    return current !== this ? current : null;
  }

  /**
   * Gets the title of the group to which this blog belongs.
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {string}
   */
  getGroupTitle(allDataBlocks) {
    const parent = this.getParentBlock(allDataBlocks);
    return parent ? (parent.group_title || parent.text) : '';
  }

  /**
   * Determines if this data block can leave/be removed from its current group.
   * 
   * @param {stic_AwfDataBlock[]} allDataBlocks 
   * @returns {boolean}
   */
  canLeaveGroup(allDataBlocks) {
    if (!this.group_root) return false;

    // Any repeatable head in the group_root chain enforces instance scoping:
    // a member inside that hierarchy cannot leave, even from an optional
    // subgroup. The topmost root is used for the relational-tree check.
    const chain = [];
    let current = this;
    while (current?.group_root) {
      const parent = allDataBlocks.find(b => b.id === current.group_root);
      if (!parent || chain.some(b => b.id === parent.id)) break;
      chain.push(parent);
      current = parent;
    }
    const topRoot = chain[chain.length - 1];
    if (!topRoot) return false;

    // Auto-added members are relational dependents of ANY block in this group
    // hierarchy (not only of the top root: an N-M parent like Llamada can bring
    // in Persona, whose FK then brings in Tasca). Manual/N-M members can leave.
    const groupIds = new Set(chain.map(b => b.id));
    chain.forEach(b => b.getDescendants(allDataBlocks).forEach(d => groupIds.add(d.id)));
    const autoAdded = [...groupIds].some(id => id !== this.id && this.isRelationalChild(id, allDataBlocks));
    if (!autoAdded) return true;

    // A relational member inside a repeatable hierarchy cannot leave: its
    // instance scoping is defined by the group loop.
    if (chain.some(b => b.is_repeatable)) return false;

    if (!topRoot.is_optional) return false;

    const mySubtreeIds = new Set([this.id, ...this.getDescendants(allDataBlocks).map(b => b.id)]);
    const remainingGroupBlockIds = [...groupIds].filter(id => !mySubtreeIds.has(id));

    // Cannot leave if this block has a MANDATORY relate/FK field pointing to a block that stays
    return !remainingGroupBlockIds.some(id => globalThis.stic_AwfGroupPolicy.hasMandatoryFk(this, id));
  }

  /**
   * Get recursively the set of IDs of all descendant blocks related to the root block 
   * through module relationships (FK / relate).
   * 
   * @param {stic_AwfDataBlock} rootBlock
   * @param {stic_AwfDataBlock[]} allDataBlocks
   * @returns {Set<string>}
   */
  getGroupTreeBlockIds(rootBlock, allDataBlocks) {
    const treeIds = new Set();
    const queue = [rootBlock.id];

    while (queue.length > 0) {
      const currentId = queue.shift();
      if (treeIds.has(currentId)) continue;
      
      treeIds.add(currentId);
      const currentBlock = allDataBlocks.find(b => b.id === currentId);
      if (!currentBlock) continue;

      allDataBlocks.forEach(candidate => {
        if (treeIds.has(candidate.id)) return;

        if (candidate.isRelationalChild(currentId, allDataBlocks)) {
          queue.push(candidate.id);
        }
      });
    }

    return treeIds;
  }

}

/**
 * Field: { 
 *   name, label, required, required_in_form, type, in_form, 
 *   type_in_form, value_type, value_options: [{value, text}], value, value_text 
 * }
 */
class stic_AwfField {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      name: '',                // Field name
      text_original: '',       // Original field text
      label: '',               // Label that will appear with the field
      description: '',         // Field description
      required: false,         // Indicates if the field is required in the data block (cannot be deleted)
      merge_filter: '',        // Merge filter in vardefs
      type_field: 'form',      // Field type: unlinked, form, fixed
      required_in_form: false, // Indicates if the field will be required in the form
      in_form: true,           // Indicates if the field will be in the form
      type_in_form: 'text',    // Editor type in the form: text, textarea, number, date, select
      subtype_in_form: 'text', // SubType of editor in the form: text, text_email, text_tel, text_url, text_password, textarea, number, data, date_time, date_datetime...
      type: '',                // Field data type
      value_type: 'editable',  // Value type: editable, selectable, fixed, dataBlock
      value_options: [],       // Options for the field value
      placeholder: '',         // The placeholder or background text in the editor
      value: '',               // The field value
      value_text: '',          // The text to display for the field value
      related_module: '',      // Related module (if applicable)
      validations: [],         // Field validations
      deleted_automatic_validations: [], // Validators explicitly deleted by the user (never re-applied automatically)
      start_new_row: false,    // Indicates if the field should start a new row in the form
      full_width: false,       // Indicates if the field should take full width in the form
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.value_options = (data.value_options || this.value_options).map(d => new stic_AwfValueOption(d));
    this.validations = (data.validations || this.validations).map(v => new stic_AwfFieldValidation(v));
    // Copy the explicit-deletion list to a fresh array (avoids shared references between field instances)
    this.deleted_automatic_validations = Array.isArray(this.deleted_automatic_validations) ? [...this.deleted_automatic_validations] : [];

    if (!data.in_form) {
      this.in_form = this.type_field != 'fixed';
    }
  }

  /**
   * Updates current Field with FieldInformation
   * @param {object} fieldInfo FieldInformation
   * FieldInformation: { name, text, type, required, default, options, inViews }
   */
  updateWithFieldInformation(fieldInfo, typeField) {
    // FieldInformation: { name, text, type, required, default, options, inViews }
    if (!fieldInfo){
      return;
    }
    typeField = typeField || this.type_field;

    this.name = fieldInfo.name;
    this.text_original = fieldInfo.text;
    this.label = utils.toFieldLabelText(fieldInfo.text);
    this.type_field = typeField;
    this.required = fieldInfo.required;
    this.required_in_form = typeField == 'form' && fieldInfo.required;
    this.type = fieldInfo.type;
    this.merge_filter = fieldInfo.merge_filter;


    this.value = "";
    this.value_text = "";

    this.type_in_form = this.getAvailableTypesInForm()[0]?.id;
    this.subtype_in_form = this.getAvailableSubtypesInForm()[0]?.id;
    this.value_type = this.getAvailableValueTypes()[0]?.id;
    if (this.value_type != 'selectable' && this.value_type != 'fixed') {
      // Reset value_options in place to keep the array reference live
      // for wizard components bound to it
      if (Array.isArray(this.value_options)) {
        this.value_options.splice(0, this.value_options.length);
      } else {
        this.value_options = [];
      }
    }
    if (fieldInfo.module) {
        this.related_module = fieldInfo.module;
    } else {
        this.related_module = '';
    }
    if (!this.isFieldInForm()) {
      this.label = '';
      this.required_in_form = false;
      this.type_in_form = '';
      this.subtype_in_form = '';
    }

    this.in_form = this.type_field != 'fixed';
    if (this.value_type == 'fixed') {
      if (fieldInfo.default != null && fieldInfo.default != '') {
        this.value = fieldInfo.default;
        this.value_text = fieldInfo.default;
      }
    }

    return this;
  }

  mustInForm() {
    return this.isFieldInForm();
  }

  isFieldInForm() {
    return this.type_field != 'fixed';
  }

  getValidationErrors() {
    let errors = [];
    
    // Name validation
    if ((this.name ?? "").trim() == '') {
      errors.push(utils.translate('LBL_ERROR_FIELD_NAME'));
    }

    if (this.isFieldInForm()) {
      if ((this.label ?? "").trim() == '') {
        errors.push(utils.translate('LBL_ERROR_FIELD_LABEL'));
      }
      if ((this.type_in_form ?? "").trim() == '') {
        errors.push(utils.translate('LBL_ERROR_FIELD_TYPE'));
      }
      if (this.value_type == 'selectable') {
        if (this.value_options.length == 0 || this.value_options.every(o => !o.is_visible)) {
          errors.push(utils.translate('LBL_ERROR_FIELD_OPTIONS'));
        }
      }
    } else {
      if (this.value == '') {
        errors.push(utils.translate('LBL_ERROR_FIELD_FIXED_EMPTY'));
      }
    }
    return errors;
  }

  isValid() {
    return this.getValidationErrors().length === 0;
  }

  isSelectCustomOptions() {
    if (this.type_field == 'unlinked' && this.type_in_form == "select") {
      return true;
    }
    if (this.type_in_form == "select" && 
        this.type != "relate" && 
        this.type != "enum" && this.type != "radioenum" && this.type != "multienum" && this.type != "bool" && this.type != "checkbox") {
      return true;
    }
    return false;
  }

  getAvailableValueTypes() {
    if (this.name == "") {
      return [];
    }
    if (this.type_field == 'fixed') {
      // if (this.type == 'relate') {
      //   return stic_AwfField.value_typeList().filter(t => t.id == 'fixed' || t.id == 'dataBlock');
      // }
      return stic_AwfField.value_typeList().filter(t => t.id == 'fixed');
    }

    // Form or unlinked
    if (this.type == 'relate' || this.type == 'enum' || this.type == 'multienum') {
      return stic_AwfField.value_typeList().filter(t => t.id == 'selectable');
    }

    return stic_AwfField.value_typeList().filter(t => t.id == 'editable');
  }

  getAvailableTypesInForm() {
    if (this.name == "") {
      return [];
    }
    if (!this.isFieldInForm()) {
      return [];
    }
    if (this.type_field == 'unlinked') {
      // Exclude 'file' type — only available for auto-configured Document blocks
      return stic_AwfField.type_in_formList().filter(t => t.id !== 'file');
    }

    let availableTypes = [];

    // text, textarea, number, date, select, hidden
    if (this.type == "enum" || this.type == "radioenum" || this.type == "multienum" || this.type == "bool" || this.type == "checkbox") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "select" || t.id == "hidden");
    } 
    else if (this.type == "relate") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "select" || t.id == "hidden");
    }
    else if (this.type == "date" || this.type == "time" || this.type == "datetime" || this.type == "datetimecombo") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "date" || t.id == "hidden");
    }
    else if (this.type == "int" || this.type == "float" || this.type == "double" || this.type == "decimal") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "number" || t.id == "select" || t.id == "hidden");
    }
    else if (this.type == "json" || this.type == "textarea" || this.type == "longtext") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "textarea" || t.id == "hidden");
    }
    else if (this.type == "name" || this.type == "phone" || this.type == "email" || this.type == "url" || 
             this.type == "password" || this.type == "encrypt") {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "text" || t.id == "select" || t.id == "hidden");
    }
    else  {
      availableTypes = stic_AwfField.type_in_formList().filter(t => t.id == "text" || t.id == "textarea" || t.id == "number" || t.id == "select" || t.id == "hidden");
    }
    
    if (this.required) {
      availableTypes = availableTypes.filter(t => t.id !== "hidden");
    }

    return availableTypes;
  }

  getTypeInActions() {
    switch (this.type) {
      case "textarea":
      case "json":
        return "textarea";
      case "int":
        return "integer";
      case "float":
      case "double":
      case "decimal":
        return "float";
      case "bool":
        return "boolean";
      case "date":
        return "date";
      case "time":
        return "time";
      case "datetime":
      case "datetimecombo":
        return "datetime-local";
      case "email":
        return "email";
      case "phone":
        return "tel";
      case "url":
        return "url";
      case "id":
      case "link":
      case "relate":
        return "relate";
      case "file": 
        return "file";
      default:
        return "text";
    }
  }

  getAvailableSubtypesInForm() {
    if (this.name == "") {
      return [];
    }
    if (!this.isFieldInForm()) {
      return [];
    }
    if (this.type_in_form == "") {
      return [];
    }

    let base_subtypes = stic_AwfField.subtype_in_formList().filter(s => s.id == this.type_in_form || s.id.startsWith(this.type_in_form + '_'));

    if (this.type_field == 'unlinked') {
      return base_subtypes;
    }

    if (base_subtypes.length <= 1) {
      return base_subtypes;
    }

    let list = [];
    if (this.isSelectCustomOptions()) {
      list.push(base_subtypes.find(s => s.id == "select"));
      list.push(base_subtypes.find(s => s.id == "select_radio"));
      
    } else if (this.type == "phone") {
      list.push(base_subtypes.find(s => s.id == "text_tel"));
      list.push(base_subtypes.find(s => s.id == "text"));

    } else if (this.type == "url") {
      list.push(base_subtypes.find(s => s.id == "text_url"));
      list.push(base_subtypes.find(s => s.id == "text"));

    } else if (this.type == "email" || (this.type == "varchar" && this.name.toLowerCase().startsWith("email"))) {
      list.push(base_subtypes.find(s => s.id == "text_email"));
      list.push(base_subtypes.find(s => s.id == "text"));

    } else if (this.type == "password" || this.type == "encrypt") {
      list.push(base_subtypes.find(s => s.id == "text_password"));
      list.push(base_subtypes.find(s => s.id == "text"));

    } else if (this.type == "date") {
      list.push(base_subtypes.find(s => s.id == "date"));

    } else if (this.type == "time") {
      list.push(base_subtypes.find(s => s.id == "date_time"));

    } else if (this.type == "datetime" || this.type == "datetimecombo") {
      list.push(base_subtypes.find(s => s.id == "date_datetime"));
      list.push(base_subtypes.find(s => s.id == "date"));

    } else if (this.type == "enum" || this.type == "radioenum" || this.type == "relate") {
      list.push(base_subtypes.find(s => s.id == "select"));
      list.push(base_subtypes.find(s => s.id == "select_radio"));

    } else if (this.type == "bool" || this.type == "check") {
      list.push(base_subtypes.find(s => s.id == "select_checkbox"));
      list.push(base_subtypes.find(s => s.id == "select_switch"));
      list.push(base_subtypes.find(s => s.id == "select"));
      list.push(base_subtypes.find(s => s.id == "select_radio"));

    } else if (this.type == "multienum") {
      list.push(base_subtypes.find(s => s.id == "select_multiple"));
      list.push(base_subtypes.find(s => s.id == "select_checkbox_list"));
      list.push(base_subtypes.find(s => s.id == "select"));
      list.push(base_subtypes.find(s => s.id == "select_radio"));
    }

    if (list.length > 0) {
        return list.filter(item => item); // Remove undefined items
    }
    return base_subtypes;
  }

  acceptPlaceholder() {
    return this.type_in_form == "text" || this.type_in_form == "textarea" || this.type_in_form == "number" || this.type_in_form == "file";
  }

  acceptValueOptions() {
    return this.type_in_form == "select" && this.subtype_in_form != "select_checkbox" && this.subtype_in_form != "select_switch";
  }

  setValueOptions(originalOptions) {
    if (this.isSelectCustomOptions() && this.acceptValueOptions()) {
      if ((this.value_options?.length ?? 0) == 0) {
        // Push in place to keep the array reference live for wizard components bound to it
        if (!Array.isArray(this.value_options)) {
          this.value_options = [];
        }
        this.value_options.push(new stic_AwfValueOption());
      }
      return this.value_options;
    }
    if (this.type_field == 'form' && this.type == 'relate' && (originalOptions?.length ?? 0) == 0 ) {
      return this.value_options;
    }

    // Clear in place to keep the array reference live for wizard components bound to it
    if (Array.isArray(this.value_options)) {
      this.value_options.splice(0, this.value_options.length);
    } else {
      this.value_options = [];
    }
    if (originalOptions) {
      originalOptions.forEach(o => {
        const optionText = (typeof o.text === 'string') ? utils.decodeHTMLString(o.text) : o.text;
        this.value_options.push(new stic_AwfValueOption({
          value: o.id,
          is_visible: true,
          text_original: optionText,
          text: optionText,
        }));
      });
    }
    return this.value_options;
  }
  
  isOptionValueModified() {
    return this.value_options.some(o => !o.is_visible || o.text_original !== o.text);
  }

  /**
   * Records the explicit deletion of a validation by the user, so
   * syncAutomaticValidators() does not re-apply it automatically.
   * @param {stic_AwfFieldValidation} validation The deleted validation
   */
  markValidationDeleted(validation) {
    if (!validation) return;
    if (!this.deleted_automatic_validations.includes(validation.validator)) {
      this.deleted_automatic_validations.push(validation.validator);
    }
  }

  /**
   * Clears the list of validators explicitly deleted by the user, so
   * syncAutomaticValidators() can apply them again (e.g. when the field
   * is replaced by another one).
   */
  clearDeletedAutomaticValidations() {
    this.deleted_automatic_validations = [];
  }

  addOrUpdateValidation(validation) {
    let newValidation = new stic_AwfFieldValidation(validation);

    // A manual (re-)add clears the explicit-deletion marker, so the
    // automatic validators sync no longer skips this validator.
    this.deleted_automatic_validations = this.deleted_automatic_validations.filter(v => v !== newValidation.validator);

    const index = this.validations.findIndex(v => v.name === validation.name);
    if (index == -1) {
      this.validations.push(newValidation);
    } else {
      this.validations[index] = newValidation;
    }
    return newValidation;
  }

  /**
   * Synchronize automatic validators based on field name, type and subtype in form.
   * Add those that apply and remove automatic ones that no longer apply.
   */
  syncAutomaticValidators() {
    const definedActions = utils.getDefinedActions();
    if (!definedActions) return;

    const validatorActions = definedActions.filter(a => a.type === 'Validator');

    validatorActions.forEach(actionDef => {
      const rules = actionDef.autoApplyRules;
      if (!rules) return;

      let isMatch = false;

      // Check by Field Type (vardef type) - ex: 'email', 'phone'
      if (rules.types && rules.types.includes(this.type)) {
        isMatch = true;
      }

      // Check by Subtype in form (editor) - ex: 'text_email', 'number'
      if (!isMatch && rules.subtypes_in_form && rules.subtypes_in_form.includes(this.subtype_in_form)) {
        isMatch = true;
      }

      // Check by Name pattern
      if (!isMatch && rules.name_patterns && rules.name_patterns.length > 0) {
        rules.name_patterns.forEach(pattern => {
          try {
            // Clean PHP strings like "/^email/i"
            const parts = pattern.match(/^\/(.*?)\/([a-z]*)$/);
            let regex;
            if (parts) {
                regex = new RegExp(parts[1], parts[2]);
            } else {
                regex = new RegExp(pattern);
            }
            
            if (regex.test(this.name)) {
              isMatch = true;
            }
          } catch(e) { console.warn("Invalid Regex in AutoApplyRules", pattern); }
        });
      }

      // Actions
      const existingIndex = this.validations.findIndex(v => v.validator === actionDef.name);
      if (isMatch) {
        // If it needs to be applied and it doesn't exist, we add it,
        // unless the user explicitly deleted it.
        if (existingIndex === -1 && !this.deleted_automatic_validations.includes(actionDef.name)) {
          const defaultParams = {};
          (actionDef.parameters || []).forEach(p => { defaultParams[p.name] = p.defaultValue || ''; });
          this.validations.push(new stic_AwfFieldValidation({
            name: utils.newId('val_'),
            validator: actionDef.name,
            message: actionDef.defaultErrorMessage || '',
            params: defaultParams,
            is_automatic: true // Mark as automatic
          }));
        }
      } else {
        // If we do NOT have to apply it, but it exists...
        if (existingIndex !== -1) {
          // Delete it if it was created automatically.
          // Respect it if user added it manually.
          if (this.validations[existingIndex].is_automatic) {
            this.validations.splice(existingIndex, 1);
          }
        }
      }
    });
  }

  static type_fieldList(asString = false) {
    return utils.getList("stic_awf_forms_field_type_field_list", asString);
  }
  get type_fieldText(){
    return stic_AwfField.type_fieldList().find(i => i.id == this.type_field)?.text;  
  }

  static type_in_formList(asString = false){
    return utils.getList("stic_awf_forms_field_type_in_form_list", asString);
  }
  get type_in_formText(){
    return stic_AwfField.type_in_formList().find(i => i.id == this.type_in_form)?.text;  
  }

  static subtype_in_formList(asString = false){
    return utils.getList("stic_awf_forms_field_subtype_in_form_list", asString);
  }
  get subtype_in_formText(){
    return stic_AwfField.subtype_in_formList().find(i => i.id == this.subtype_in_form)?.text;  
  }

  static value_typeList(asString = false){
    return utils.getList("stic_awf_forms_field_value_type_list", asString);
  }
  get value_typeText(){
    return stic_AwfField.value_typeList().find(i => i.id == this.value_type)?.text;  
  }
}

class stic_AwfFieldValidation {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      name: '',         // Validation name
      validator: '',    // Name of the validation action (ex: RegexValidatorAction)
      message: '',      // Custom error message
      params: {},       // Parameters (ex: { pattern: '...' })
      conditions: [],   // Conditions to execute the validation (all must be accomplished)

      is_automatic: false, // Indicates if the validation is automatic
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.conditions = (data.conditions || this.conditions).map(c => new stic_AwfCondition(c));
  }

  isValid() {
    if ((this.name??"").trim()=='') return false;
    if ((this.validator??"").trim()=='') return false;

    return true;
  }
}

/**
 * ValueOption: { 
 *    value, is_visible, text_original, text
 *  }
 */
class stic_AwfValueOption{
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      value: '',          // Option value
      is_visible: true,   // Indicates if it will be shown
      text_original: '',  // Original option text
      text: '',           // Option text
      score: null,        // Option score
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
  }
}

/**
 * DuplicateDetection: {
 *   fields: [<field_name>], on_duplicate
 * }
 */
class stic_AwfDuplicateDetection {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      fields: [],              // Array with the name of fields for duplicate detection
      on_duplicate: "enrich"   // Action to perform with duplicates: update, enrich, skip, error
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
  }

  static on_duplicateList(asString = false){
    return utils.getList("stic_awf_forms_datablock_duplicate_action_list", asString);
  }
  get on_duplicateText(){
    return stic_AwfDuplicateDetection.on_duplicateList().find(i => i.id == this.on_duplicate)?.text;  
  }
}

/**
 * Flow: {
 *   name,
 *   actions: [{ order, action_name, params: [{name, source, value}],
 * } 
 */
class stic_AwfFlow {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      id: utils.newId("awffa"), // ID of the action flow
      name: "",                 // Name of the action flow
      label: "",                // The label to translate for the name
      text: "",                 // The text to display
      actions: [],              // The actions of the Flow
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.actions = (data.actions || this.actions).map(f => new stic_AwfAction(f));
  }

  getText() {
    if (this.id && (String(this.id).endsWith('_ok') || String(this.id).endsWith('_err'))) {
      const isOk = String(this.id).endsWith('_ok');
      const parentActionId = isOk ? this.id.slice(0, -3) : this.id.slice(0, -4);

      if (window.alpineComponent && window.alpineComponent.formConfig) {
        for (const f of window.alpineComponent.formConfig.flows) {
          const parentAction = f.actions.find(a => a.id === parentActionId);
          if (parentAction) {
            const suffixText = isOk ? parentAction.flow_success_text : parentAction.flow_error_text;
            return (parentAction.text || parentAction.title) + ": " + (suffixText || "");
          }
        }
      }
    }
    
    return this.label != "" ? utils.translate(this.label) : this.text;
  }

  hasTerminalAction() {
    return this.actions.some(a => a.is_terminal);
  }

  /**
   * Indicates whether the flow has an unconditional terminal action
   * @param {string} [excludeActionId] Action ID to ignore (e.g. the action being edited)
   * @returns {boolean}
   */
  hasUnconditionalTerminal(excludeActionId = null) {
    return this.actions.some(a =>
      a.is_terminal && a.id !== excludeActionId &&
      !(a.conditions?.length > 0 && a.conditions[0].field_name));
  }
}

class stic_AwfCondition {
    constructor(data = {}) {
      // 1. Set default values
      Object.assign(this, {
        field_name: '',          // Field name to evaluate
        operator: 'Equal_To',    // Operator 
        value: '',               // Value to compare
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects
    }

    isEmpty() {
        return this.field_name === '' || this.value === '';
    }

    // TODO: Expand the list of operators (see: stic_custom_views_operator_list) 
}

class stic_AwfAction {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      id: utils.newId("awfa"),  // Action ID
      name: "",                 // Internal name of the action
      title: "",                // Action title (generic name)
      text: "",                 // Text to display for the action
      description: "",          // Action description
      requisite_actions: [],    // Array with the identifiers of the actions prior to the current one
      category: 'data',         // Action category
      parameters: [],           // Action parameters
      is_user_selectable: true, // Indicates if the action is user selectable
      is_automatic: false,      // Indicates if the action is automatic
      is_terminal: false,       // Indicates if the action is terminal
      order: 0,                 // Execution order of the action
      conditions: [],           // Conditions to execute the action (all must be accomplished)
      continue_on_error: false, // Indicates if the flow should continue if this action fails
      flow_success_id: null,    // ID of the success flow
      flow_error_id: null,      // ID of the failure flow
      flow_success_text: null,  // Final text for the success flow
      flow_error_text: null,    // Final text for the failure flow
      repeat_group: null,       // Optional action-group metadata: { rootBlockId, groupTitle, isRoot }
    });

    this.flow_success_text = utils.translate("LBL_FLOW_DEFERRED_MAIN");
    this.flow_error_text = utils.translate("LBL_FLOW_ONERROR");

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.parameters = (data.parameters || this.parameters).map(a => new stic_AwfActionParameter(a));
    this.conditions = (data.conditions || this.conditions).map(c => new stic_AwfCondition(c));
  }

  get is_fixed_order() {
    if (this.is_automatic && this.order == -1) return false;
    return this.order != 0;
  }

  isValid() {
    const allActions = utils.getDefinedActions();
    const actionDef = allActions.find(a => a.name === this.name);
    return this.parameters.every(param => {
      if (!param.required) return true;
      if (param.type === 'optionSelector' && actionDef) {
        const paramDef = actionDef.parameters.find(p => p.name === param.name);
        const optDef = (paramDef?.selectorOptions || []).find(o => o.name === param.selectedOption);
        if (optDef?.resolvedType === 'empty') {
          param.value = optDef.name;
          param.value_text = optDef.text;
          return true;
        }
      }
      return param.value !== null && param.value !== '';
    });
  }

  static category_in_formList(asString = false){
    return utils.getList("stic_awf_forms_action_definition_category_list", asString);
  }
  get category_in_formText(){
    return stic_AwfAction.category_in_formList().find(i => i.id == this.category)?.text;  
  }
}

class stic_AwfActionParameter {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      name: '',                // Parameter name
      text: '',                // Parameter text
      type: '',                // Parameter type: value, field, dataBlock, crmRecord, optionSelector
      dataType: '',            // Data type for value parameters: text, number, date, etc.
      required: false,         // Indicates if the parameter is required
      value: '',               // Parameter value
      value_text: '',          // Text to display for the parameter value
      selectedOption: '',      // Selected option (if applicable)
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
  }
}

class stic_AwfLayout {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      theme: new stic_AwfTheme(),      // Visual variables of the form

      web_title: utils.translate('LBL_THEME_WEB_TITLE_VALUE'),  // Title of the web page

      header_html: '',             // Html with the header of the form
      footer_html: '',             // Html with the footer of the form

      // Submit button text
      submit_button_text: utils.translate('LBL_THEME_SUBMIT_BUTTON_TEXT_VALUE'),

      // Text in case of closed form
      closed_form_title: utils.translate('LBL_THEME_CLOSED_FORM_TITLE_VALUE'),
      closed_form_text: utils.translate('LBL_THEME_CLOSED_FORM_TEXT_VALUE'),

      // Default text: Data processed
      processed_form_title: utils.translate('LBL_THEME_PROCESSED_FORM_TITLE_VALUE'),
      processed_form_text: utils.translate('LBL_THEME_PROCESSED_FORM_TEXT_VALUE'),

      // Default text: Data received
      receipt_form_title: utils.translate('LBL_THEME_RECEIPT_FORM_TITLE_VALUE'),
      receipt_form_text: utils.translate('LBL_THEME_RECEIPT_FORM_TEXT_VALUE'),

      custom_css: '',              // Custom CSS
      custom_js: '',               // Custom JS

      structure: [],               // Array of Sections
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects
    this.theme = new stic_AwfTheme(data.theme ?? {});
    this.structure = (data.structure || this.structure).map(s => stic_AwfLayoutSection.fromData(s, true));
    // A saved config may carry two top-level sections with the same id (from a
    // legacy sync): sanitize on load so the wizard never renders duplicate
    // x-for keys before the first sync runs.
    this.ensureUniqueSectionIds();

    // Decode: If it comes from the DB (JSON), it will come in Base64. If it is new, it will be empty.
    this.header_html = utils.fromBase64(this.header_html);
    this.footer_html = utils.fromBase64(this.footer_html);
    if (this.custom_css) this.custom_css = utils.fromBase64(this.custom_css);
    if (this.custom_js) this.custom_js = utils.fromBase64(this.custom_js);
  }

  /**
   * Synchronizes the visual structure with the actual data blocks.
   *
   * Layout model: `structure` holds top-level sections. A section is either:
   *  - a STANDALONE section: holds standalone blocks (shared manual sections allowed);
   *  - a GROUP section: holds NESTED SECTIONS, each holding data blocks of the group
   *    (the group's root block is a normal block element inside a nested section).
   *
   * Invariants enforced:
   *  - every renderable block is placed exactly once (deleted/duplicate/non-renderable
   *    references are removed, recursively);
   *  - a block always lives in the top-level section of its TOP-LEVEL root
   *    (the whole group_root chain is walked, order-independent);
   *  - group members live inside their group section's nested sections;
   *  - blocks ungrouped in step 2 are extracted to their own top-level section;
   *  - user-created sections (including empty and nested ones) are preserved.
   *
   * @param {stic_AwfDataBlock[]} dataBlocks Current list of data blocks
   */
  syncWithDataBlocks(dataBlocks) {
    const placedBlockIds = new Set();      // Blocks represented in the layout (whole or unbundled)
    const wholeBlockPlaced = new Set();    // Blocks represented by a whole block element
    const fragmentKeys = new Set();        // blockId::fieldName — each field renders once
    const fragmentsByBlock = new Map();    // blockId -> [{ section, el }]

    // ---- 0. Remove section-cycle edges before recursive layout walks. ----
    const repairCycles = (section, ancestorIds) => {
      section.elements = section.elements.filter(el => {
        if (el.type !== 'section') return true;
        if (ancestorIds.has(el.id)) return false; // Cycle edge: remove it
        return true;
      });
      const childIds = new Set(ancestorIds);
      childIds.add(section.id);
      section.elements.forEach(el => { if (el.type === 'section') repairCycles(el, childIds); });
    };
    this.structure.forEach(s => repairCycles(s, new Set()));

    // A SERVER-DATA OPTIONAL block (no visible field anywhere in its tree, but
    // it has fields and is optional) is kept in the layout: its section hosts
    // the activation switch and, when on, the server persists the record.
    const isServerDataOptional = (block) => block.is_optional
      && (block.fields.length > 0 || block.getDescendants(dataBlocks).some(b => b.fields.length > 0));
    // Hidden fields are inputs even when they draw no visible control
    const isRenderable = (block) => block.hasRenderableInputs()
      || block.getDescendants(dataBlocks).some(b => b.hasRenderableInputs())
      || isServerDataOptional(block);
    const isGroupHead = (block) => block.is_repeatable || block.is_optional || block.getChildren(dataBlocks).length > 0;
    // Top-level root of a block, walking the whole group_root chain (order-independent)
    const topRootIdOf = (block, seen = new Set()) => {
      if (!block || !block.group_root || block.group_root === '') return block?.id ?? null;
      if (seen.has(block.id)) return null;
      seen.add(block.id);
      const parent = dataBlocks.find(b => b.id === block.group_root);
      return parent ? topRootIdOf(parent, seen) : null;
    };

    // ---- 1. Recursive cleanup: drop deleted/duplicate/non-renderable elements
    //         (whole blocks AND unbundled field fragments). Sections (including
    //         nested ones) are user structure: always kept.
    const cleanElements = (section) => {
      section.elements = section.elements.filter(el => {
        if (el.type === 'section') { cleanElements(el); return true; }
        if (el.type === 'field') {
          // Unbundled field fragment (ref_id points to the data block)
          const block = dataBlocks.find(b => b.id === el.ref_id);
          if (!block) return false;                                  // The block no longer exists
          const field = block.fields.find(f => f.name === el.field_name);
          if (!field || field.type_field === 'fixed') return false;  // Nothing to render
          if (wholeBlockPlaced.has(block.id)) return false;            // A whole element already represents the block
          const key = block.id + '::' + el.field_name;
          if (fragmentKeys.has(key)) return false;                   // Duplicate fragment
          fragmentKeys.add(key);
          if (!fragmentsByBlock.has(block.id)) fragmentsByBlock.set(block.id, []);
          fragmentsByBlock.get(block.id).push({ section, el });
          // The block is represented by its fragments: the orphan pass must not
          // re-create it as a whole block element
          placedBlockIds.add(block.id);
          return true;
        }
        if (el.type !== 'datablock') return true;
        const block = dataBlocks.find(b => b.id === el.ref_id);
        if (!block) return false;                    // The block no longer exists
        if (placedBlockIds.has(el.ref_id)) return false; // It's a duplicate
        if (!isRenderable(block)) return false;      // No input to render
        placedBlockIds.add(el.ref_id);
        wholeBlockPlaced.add(el.ref_id);
        return true;
      });
    };
    this.structure.forEach(cleanElements);

    // ---- 2. Normalization of unbundled blocks (field fragments) ----
    // A block stays unbundled when every rendered field has exactly one
    // fragment — any block can be unbundled in step 4, the "group head"
    // concept does not apply there. When the block is ALSO represented by a
    // whole block element elsewhere, the fragments are redundant: dropped.
    // Otherwise (typically a field added in step 2 AFTER the user unbundled
    // the block in step 4) the user's field distribution is PRESERVED: the
    // missing fields are appended as new fragments right after the block's
    // last fragment in the FIRST section (tree order) that already holds a
    // fragment of the block. Collapsing every fragment back into one whole
    // block element would move ALL the fields into a single section, wiping
    // out the sections the user split the block into.
    fragmentsByBlock.forEach((fragments, blockId) => {
      const block = dataBlocks.find(b => b.id === blockId);
      if (!block) return;
      const renderedFields = block.fields.filter(f => f.type_field !== 'fixed');
      const fullyUnbundled = renderedFields.length > 0
        && renderedFields.every(f => fragmentKeys.has(blockId + '::' + f.name));
      if (fullyUnbundled) return; // Keep the fragments

      // The block already has a whole element representing it: fragments are
      // redundant (they would render the fields twice)
      if (wholeBlockPlaced.has(blockId)) {
        fragments.forEach(({ section, el }) => {
          const i = section.elements.indexOf(el);
          if (i >= 0) section.elements.splice(i, 1);
        });
        fragmentsByBlock.delete(blockId);
        return;
      }

      // Partially unbundled: keep every fragment where it is and append the
      // missing fields as new fragments in the first section that holds one
      const anchorSection = fragments[0].section;
      // Position right after the block's LAST fragment in that section (the
      // new fields extend the block's own fragment run, never other blocks')
      let insertIndex = -1;
      anchorSection.elements.forEach((el, i) => {
        if (el.type === 'field' && el.ref_id === blockId) insertIndex = i;
      });
      if (insertIndex < 0) insertIndex = anchorSection.elements.indexOf(fragments[0].el);
      // Missing rendered fields, in the block's own field order
      renderedFields.filter(f => !fragmentKeys.has(blockId + '::' + f.name)).forEach(field => {
        const fragment = new stic_AwfLayoutElement({ type: 'field', ref_id: blockId, field_name: field.name });
        anchorSection.elements.splice(Math.min(++insertIndex, anchorSection.elements.length), 0, fragment);
        fragmentKeys.add(blockId + '::' + field.name);
        // Register the new fragment so the group-fragment adoption pass below
        // re-homes it together with the pre-existing ones
        fragments.push({ section: anchorSection, el: fragment });
        placedBlockIds.add(blockId);
      });
    });

    // ---- Helpers over (possibly nested) section content ----
    const firstBlockOf = (section) => {
      for (const el of section.elements) {
        if (el.type === 'datablock') {
          const b = dataBlocks.find(x => x.id === el.ref_id);
          if (b) return b;
        } else if (el.type === 'section') {
          const b = firstBlockOf(el);
          if (b) return b;
        }
      }
      return null;
    };
    // Whether `inner` is `outer` itself or lives anywhere inside it. Sections
    // are tracked by id: under Alpine reactive proxies reference identity is
    // unreliable, and a corrupted structure with a cycle would recurse forever.
    const sectionContainsSection = (outer, inner, seen = new Set()) => {
      if (outer.id === inner.id) return true;
      if (seen.has(outer.id)) return false;
      seen.add(outer.id);
      return outer.elements.some(el => el.type === 'section' && sectionContainsSection(el, inner, seen));
    };

    // Find or create a block host inside the group's instance-template child.
    // Track sections by id because Alpine proxies break reference identity.
    const findBlockHostSection = (hostRoot, block, seen = new Set()) => {
      if (seen.has(hostRoot.id)) return null;
      seen.add(hostRoot.id);
      for (const el of hostRoot.elements) {
        if (el.type !== 'section' || seen.has(el.id)) continue;
        if (el.elements.some(e => e.ref_id === block.id)) return el;
        const nestedHost = findBlockHostSection(el, block, seen);
        if (nestedHost) return nestedHost;
      }
      return null;
    };
    // The group's TEMPLATE child: identified by the persistent groupTemplate
    // marker (legacy configs are recognized by their tab_item container type
    // and upgraded in place). The container type follows the group's flavor
    // (tabs parent -> tab_item pane; panel/card parent -> plain panel), so the
    // marker — not the container type — is the structural identity.
    const findGroupTemplate = (groupSection) => {
      let template = groupSection.elements.find(el => el.type === 'section' && el.groupTemplate === true);
      if (!template) {
        template = groupSection.elements.find(el => el.type === 'section' && el.containerType === 'tab_item');
        if (template) template.groupTemplate = true;
      }
      return template || null;
    };
    // Default template title: the group root's SINGULAR element name (defined in
    // step 2). Fallback to the generic "Element" label when unset.
    const groupTemplateTitle = (rootBlock) => {
      return (rootBlock && rootBlock.element_singular_name) || utils.translate('LBL_SECTION_TEMPLATE_TITLE');
    };
    // Default group section title: the group's name
    const groupSectionTitle = (block) => {
      return block ? (block.group_title || block.text) : '';
    };
    // Whether a section holds a whole-block element of `block` (at any depth)
    const sectionContainsBlock = (section, block, seen = new Set()) => {
      if (seen.has(section.id)) return false;
      seen.add(section.id);
      if (section.elements.some(e => e.ref_id === block.id)) return true;
      return section.elements.some(e => e.type === 'section' && sectionContainsBlock(e, block, seen));
    };
    // Whether the EXACT element instance lives inside `root`'s subtree
    // (used to tell "this element travelled with the moved group" from
    // "this is another copy of the same block elsewhere")
    const treeContainsElement = (root, target, seen = new Set()) => {
      if (!root || seen.has(root)) return false;
      seen.add(root);
      if ((root.elements || []).some((el) => el === target)) return true;
      return (root.elements || []).some((el) => el.type === 'section' && treeContainsElement(el, target, seen));
    };
    // Whether `block` is a DESCENDANT of the group owned by `groupRootId`
    // (walks the whole group_root chain). Guards the "nested group head" logic
    // from being applied to an ANCESTOR of the group being processed.
    const isDescendantOfGroup = (groupRootId, block) => {
      let cur = block;
      const seen = new Set();
      while (cur && !seen.has(cur.id)) {
        seen.add(cur.id);
        if (!cur.group_root || cur.group_root === '') return false;
        if (cur.group_root === groupRootId) return true;
        cur = dataBlocks.find(b => b.id === cur.group_root);
      }
      return false;
    };
    // Whether `block` needs its OWN designated group section while the group
    // `groupRootId` is being processed: every group head but the group's own root
    // (the root is hosted as a plain section inside its own template)
    const needsOwnGroupSection = (groupRootId, block) =>
      block.id !== groupRootId && isGroupHead(block) && isDescendantOfGroup(groupRootId, block);
    // The designated group section of a group root, wherever it lives inside
    // `hostRoot` (the top level or nested inside another group's template)
    const findDesignatedSection = (rootId, hostRoot) => {
      let found = null;
      const walk = (section, seen) => {
        if (found || seen.has(section.id)) return;
        seen.add(section.id);
        if (section.isGroupSection && section.groupRootBlockId === rootId) { found = section; return; }
        section.elements.forEach(el => { if (el.type === 'section') walk(el, seen); });
      };
      walk(hostRoot, new Set());
      return found;
    };
    // The DIRECT child section of `hostRoot` that hosts `block` (the block's own
    // nested section inside the group's template), if it already exists
    const findDirectChildHost = (hostRoot, block, seen = new Set()) => {
      if (seen.has(hostRoot.id)) return null;
      seen.add(hostRoot.id);
      for (const el of hostRoot.elements) {
        if (el.type !== 'section' || seen.has(el.id)) continue;
        if (sectionContainsBlock(el, block)) return el;
      }
      return null;
    };
    // Turns `section` into the designated group section of `block`, keeping the
    // object identity (Alpine bindings keep working) and giving it its element
    // template
    const designateGroupSection = (section, block) => {
      if (!(section.isGroupSection && section.groupRootBlockId === block.id)) {
        Object.setPrototypeOf(section, stic_AwfLayoutGroupSection.prototype);
        section.kind = 'group';
        section.groupRootBlockId = block.id;
        // Title-visibility default for a NEW group section: an optional group
        // hides its title by default (the include-switch label already names
        // the group; the wizard checkbox can re-enable it). Only at creation:
        // running this on every sync would overwrite the user's choice.
        section.showTitle = !block.is_optional;
      }
      if (!section.is_custom_title) section.title = groupSectionTitle(block);
      ensureGroupTemplate(section, block);
      return section;
    };
    const blockHostSection = (groupSection, block, seen = new Set()) => {
      if (seen.has(block.id)) return null;
      seen.add(block.id);
      // Group content lives inside the instance-template child.
      const template = findGroupTemplate(groupSection);
      if (!template) return groupSection; // Defensive (the template pass creates it)
      // A member of a NESTED subgroup (its DIRECT group head is not this
      // group's root) is hosted inside that subgroup's OWN designated section,
      // never directly in this template: it renders and posts per
      // (ancestor, subgroup) instance pair. Walk the block's group_root chain
      // from this group's root down to its direct head, descending through the
      // intermediate heads' designated sections (chain-built with cycle
      // guards; a missing intermediate section falls back to this template).
      const headChain = [];
      {
        const chainSeen = new Set([block.id]);
        let cur = dataBlocks.find(b => b.id === block.group_root);
        while (cur && !chainSeen.has(cur.id)) { chainSeen.add(cur.id); headChain.unshift(cur); cur = dataBlocks.find(b => b.id === cur.group_root); }
      }
      let hostRoot = groupSection;
      for (let i = 0; i < headChain.length; i++) {
        if (headChain[i].id !== hostRoot.groupRootBlockId) continue;
        if (i + 1 >= headChain.length) break;              // hostRoot is the direct head's section
        const sub = findDesignated(headChain[i + 1].id);
        if (!sub || sub === hostRoot) break;
        hostRoot = sub;
      }
      if (hostRoot !== groupSection) return blockHostSection(hostRoot, block);
      const ownGroupSection = needsOwnGroupSection(groupSection.groupRootBlockId, block);
      // The subgroup's OWN designated section, when it already exists, is the
      // section that represents the group: the block's host sections live INSIDE
      // its template, so they must never be designated again.
      const designated = ownGroupSection ? findDesignatedSection(block.id, template) : null;
      const host = findBlockHostSection(template, block);
      if (host) {
        // An existing host of a NESTED group head becomes that group's own
        // designated section (in place: identity preserved)
        return ownGroupSection && !designated ? designateGroupSection(host, block) : host;
      }
      // Reuse the designated section created for this subgroup, so repeated
      // syncs never duplicate it
      if (designated) return designated;
      let container = template;
      if (block.group_root && block.group_root !== groupSection.groupRootBlockId
        && isDescendantOfGroup(groupSection.groupRootBlockId, block)) {
        const parent = dataBlocks.find(b => b.id === block.group_root);
        if (parent) {
          const parentHost = blockHostSection(groupSection, parent, seen);
          if (parentHost) container = parentHost;
        }
      }
      // The container may itself be a nested group section: its content belongs
      // inside ITS own element template
      if (container.isGroupSection) {
        const containerTemplate = findGroupTemplate(container);
        if (containerTemplate) container = containerTemplate;
      }
      const nested = ownGroupSection
        ? new stic_AwfLayoutGroupSection({ title: groupSectionTitle(block), groupRootBlockId: block.id })
        : new stic_AwfLayoutSection({ title: block.text });
      container.elements.push(nested);
      if (ownGroupSection) { nested.showTitle = !block.is_optional; ensureGroupTemplate(nested, block); }
      return nested;
    };
    // Returns the group's TEMPLATE child, creating it (as the first child, holding the whole instance content) when missing.
    const ensureGroupTemplate = (groupSection, rootBlock) => {
      let template = findGroupTemplate(groupSection);
      if (!template) {
        template = new stic_AwfLayoutSection({
          title: groupTemplateTitle(rootBlock),
          containerType: 'tab_item',
        });
        template.groupTemplate = true;
        // The template title is ALWAYS visible (spec: it names the instances /
        // tab panes). The unified group panel lets the user set the singular
        // record name; visibility itself is not user-configurable.
        template.showTitle = true;
        groupSection.elements.unshift(template);
      }
      return template;
    };

    // ---- 2b. Group section designation: every group (a root block that is a
    //          group head) has exactly ONE designated group section representing
    //          it (kind: 'group' + groupRootBlockId), at the TOP LEVEL or NESTED
    //          inside another section (a group section moved into one of them in
    //          the wizard). The designation does NOT depend on the section content
    //          (blocks may be whole elements or unbundled field fragments anywhere).
    // Sections whose group no longer exists go back to plain (content preserved).
    // Group-only micro-copy labels (toggle/add/remove) make no sense on a plain
    // section: cleared so they cannot resurface if the group is re-created.
    // Walks EVERY designated group section (top-level and nested) in tree order
    const eachDesignated = (fn) => {
      const walk = (section) => {
        if (section.isGroupSection) fn(section);
        section.elements.forEach(el => { if (el.type === 'section') walk(el); });
      };
      this.structure.forEach(walk);
    };
    // Demote a removed group and lift its template children into the parent.
    // Collect first so structural splicing cannot skip siblings.
    const demoteSectionLifted = (s) => {
      s.kind = '';
      s.groupRootBlockId = '';
      s.toggle_label = '';
      s.add_button_label = '';
      s.remove_button_label = '';
      const template = (s.elements || []).find(el => el.type === 'section' && el.groupTemplate === true);
      const released = template
        ? [...s.elements.filter(el => el.id !== template.id), ...template.elements]
        : [...(s.elements || [])];
      // Parent levels hold sections only; wrap consecutive raw elements.
      const lifted = [];
      let wrapper = null;
      released.forEach(el => {
        if (el.type === 'section') { lifted.push(el); wrapper = null; return; }
        if (!wrapper) { wrapper = new stic_AwfLayoutSection({ elements: [] }); lifted.push(wrapper); }
        wrapper.elements.push(el);
      });
      const replaceIn = (arr) => {
        const i = arr.findIndex(item => item && item.id === s.id);
        if (i >= 0) { arr.splice(i, 1, ...lifted); return true; }
        return false;
      };
      if (replaceIn(this.structure)) return;
      const walk = (sec) => {
        const i = (sec.elements || []).findIndex(el => el && el.id === s.id);
        if (i >= 0) { sec.elements.splice(i, 1, ...lifted); return true; }
        return (sec.elements || []).some(el => el.type === 'section' && walk(el));
      };
      this.structure.some(walk);
    };
    const demoteRootless = [];
    eachDesignated(s => {
      const gBlock = dataBlocks.find(b => b.id === s.groupRootBlockId);
      // A group section stays valid while its root is a group head. The root
      // does NOT have to be top level: a group head nested in another group
      // (any depth) is a group of its own and owns its designated section.
      if (!gBlock || !isGroupHead(gBlock)) demoteRootless.push(s);
    });
    demoteRootless.forEach(demoteSectionLifted);
    // De-duplicate: only ONE designated section per group root stays. When the
    // same root has several (a subgroup linked into a parent used to leave a
    // stale top-level copy), the one that CARRIES CONTENT wins — tree order
    // alone could keep an empty remnant and demote the real one. The losers are
    // demoted AND unwrapped (an empty one dissolves entirely; one with user
    // content keeps it, one level up, without the group's stray wrapper).
    const hasContentElements = (section, seen = new Set()) => {
      if (!section || seen.has(section)) return false;
      seen.add(section);
      return (section.elements || []).some(el => el.type === 'datablock' || el.type === 'field'
        || (el.type === 'section' && hasContentElements(el, seen)));
    };
    const designatedByRoot = new Map();
    eachDesignated(s => {
      if (!designatedByRoot.has(s.groupRootBlockId)) designatedByRoot.set(s.groupRootBlockId, []);
      designatedByRoot.get(s.groupRootBlockId).push(s);
    });
    const seenGroupRoots = new Set();
    designatedByRoot.forEach(sections => {
      const survivor = sections.find(s => hasContentElements(s)) || sections[0];
      seenGroupRoots.add(survivor.groupRootBlockId);
      sections.forEach(s => {
        if (s === survivor) return;
        demoteSectionLifted(s);
      });
    });
    // Whether a section lives inside the TEMPLATE of some group section (i.e. it
    // represents a MEMBER of that group), as opposed to inside a plain top-level
    // section (a group section the user moved there on purpose, which stays)
    const isInsideGroupTemplate = (target) => {
      let found = false;
      const walk = (sec, insideTemplate) => {
        if (found) return;
        if (sec.id === target.id) { found = insideTemplate; return; }
        sec.elements.forEach(el => {
          if (found || el.type !== 'section') return;
          walk(el, insideTemplate || el.groupTemplate === true);
        });
      };
      this.structure.forEach(s => { if (!found) walk(s, false); });
      return found;
    };
    // A group root that is no longer a member of another group (the user
    // ungrouped it) must have its designated section at the level where its group
    // lives. A designation left nested inside another group's template is
    // RELEASED and its wrapper dissolved, so the top-level designation below
    // builds the canonical section at the top level and the parent group's
    // template keeps no stray shells.
    const demoteReleased = [];
    eachDesignated(s => {
      const gBlock = dataBlocks.find(b => b.id === s.groupRootBlockId);
      if (!gBlock || !gBlock.is_root) return;         // Still a member: keep it nested
      if (this.structure.includes(s)) return;        // Already at the top level
      if (!isInsideGroupTemplate(s)) return;         // User-nested top-level section: keep it
      demoteReleased.push(s);
      seenGroupRoots.delete(gBlock.id);
    });
    demoteReleased.forEach(demoteSectionLifted);
    // New top-level sections created during THIS sync: group homes from the
    // designation below plus root homes from extraction/orphans
    // { section, afterSection, rootId } — pass 6 inserts/orders them.
    const newSectionsForRoots = [];
    // Designate (legacy heuristic) or create
    const firstReferencedBlockOf = (section) => {
      for (const el of section.elements) {
        if (el.type === 'section') {
          const nested = firstReferencedBlockOf(el);
          if (nested) return nested;
        } else if (el.ref_id) {
          const block = dataBlocks.find(b => b.id === el.ref_id);
          if (block) return block;
        }
      }
      return null;
    };
    dataBlocks.forEach(block => {
      if (!block.is_root || !isGroupHead(block)) return;
      if (seenGroupRoots.has(block.id)) return; // Already designated (top-level or nested)
      const candidate = this.structure.find(s => {
        if (s.kind === 'group') return false;
        const first = firstReferencedBlockOf(s);
        return first && topRootIdOf(first) === block.id;
      });
      if (candidate) {
        // Convert IN PLACE: the object identity is kept (Alpine bindings keep working)
        Object.setPrototypeOf(candidate, stic_AwfLayoutGroupSection.prototype);
        candidate.kind = 'group';
        candidate.groupRootBlockId = block.id;
        if (!candidate.is_custom_title) candidate.title = groupSectionTitle(block);
        // New group section: optional groups hide their title by default
        candidate.showTitle = !block.is_optional;
      } else {
        // Create the group section (its content will be filled by the passes below)
        const home = new stic_AwfLayoutGroupSection({ title: groupSectionTitle(block), groupRootBlockId: block.id });
        home.showTitle = !block.is_optional; // optional groups hide their title by default
        this.structure.push(home);
        newSectionsForRoots.push({ section: home, afterSection: null, rootId: block.id });
      }
    });
    // Finds the (single) designated group section of a group root, wherever it
    // lives (top level or nested inside another section)
    const findDesignated = (rootId) => {
      let found = null;
      eachDesignated(s => { if (!found && s.groupRootBlockId === rootId) found = s; });
      return found;
    };
    // Nested heads get a designated section inside their direct parent's template.
    const designateNestedGroups = () => {
      // Saved block order is not guaranteed to be parent-before-child.
      const depthOf = (b) => {
        let d = 0, cur = b;
        const seen = new Set([b.id]);
        while (cur.group_root && !seen.has(cur.group_root)) {
          seen.add(cur.group_root);
          const parent = dataBlocks.find(x => x.id === cur.group_root);
          if (!parent) break;
          d++; cur = parent;
        }
        return d;
      };
      const ordered = dataBlocks.slice().sort((x, y) => depthOf(x) - depthOf(y));
      ordered.forEach(block => {
        if (block.is_root) return;              // Top-level roots: designated above
        if (!isGroupHead(block)) return;        // Plain member: hosted in a plain section

        // Keep each subgroup in its direct parent's template.
        const parentBlock = dataBlocks.find(b => b.id === block.group_root);
        if (!parentBlock || !isGroupHead(parentBlock)) return;
        const parentSection = findDesignated(parentBlock.id);
        if (!parentSection) return;
        const parentTemplate = ensureGroupTemplate(parentSection, parentBlock);
        if (!parentTemplate) return;

        const existing = findDesignated(block.id);
        if (existing) {
          if (sectionContainsSection(parentTemplate, existing)) return;
          if (sectionContainsSection(existing, parentTemplate)) return; // malformed hierarchy: never create a cycle
          // Relocate the section without rebuilding its subtree.
          this.structure = this.structure.filter(s => s.id !== existing.id);
          const detach = (sec, seen = new Set()) => {
            if (!sec || seen.has(sec.id)) return false;
            seen.add(sec.id);
            const idx = (sec.elements || []).findIndex(el => el && el.id === existing.id);
            if (idx >= 0) { sec.elements.splice(idx, 1); return true; }
            return (sec.elements || []).some(el => el.type === 'section' && detach(el, seen));
          };
          this.structure.forEach(sec => detach(sec));
          parentTemplate.elements.push(existing);
          return;
        }

        // Reuse the existing host or create one for later content passes.
        let host = findDirectChildHost(parentTemplate, block);
        if (!host) {
          host = new stic_AwfLayoutSection({ title: block.text });
          parentTemplate.elements.push(host);
        }
        designateGroupSection(host, block);
      });
    };
    designateNestedGroups();
    // Migrate legacy group labels from blocks to their designated sections.
    eachDesignated(s => {
      const gBlock = dataBlocks.find(b => b.id === s.groupRootBlockId);
      if (!gBlock) return;
      ['toggle_label', 'add_button_label', 'remove_button_label'].forEach(key => {
        if (typeof gBlock[key] === 'string' && gBlock[key] !== '') {
          if (!s[key]) s[key] = gBlock[key];
          delete gBlock[key];
        }
      });
    });
    // Adopt the unbundled fragments of the group's members: they must render
    // inside the group's loop, so they cannot stay in outside sections
    fragmentsByBlock.forEach((fragments, blockId) => {
      const block = dataBlocks.find(b => b.id === blockId);
      if (!block) return;
      const rootId = topRootIdOf(block);
      if (!rootId) return;
      const root = dataBlocks.find(b => b.id === rootId);
      if (!root || !isGroupHead(root)) return;
      const home = findDesignated(root.id);
      if (!home) return;
      const host = blockHostSection(home, block);
      fragments.forEach(({ section, el }) => {
        const i = section.elements.indexOf(el);
        if (i < 0 || sectionContainsSection(home, section)) return;
        // A section that holds ONLY this block's fragments is the user's own
        // unbundled layout for the block (created in step 4). Stripping its
        // fragments here left the section EMPTY and later passes dropped it,
        // so the user's section disappeared when the parent became a group.
        // Move the whole section (identity, title and subtree intact) into the
        // block's host inside the group instead of extracting its fragments.
        const ownElements = (section.elements || []).filter(e => e.type === 'datablock' || e.type === 'field');
        if (ownElements.length > 0 && ownElements.every(e => e.ref_id === blockId) && section !== host) {
          const detach = (parent, seen = new Set()) => {
            if (!parent || seen.has(parent.id)) return false;
            seen.add(parent.id);
            const idx = parent.elements.findIndex(e => e.id === section.id);
            if (idx >= 0) { parent.elements.splice(idx, 1); return true; }
            return parent.elements.some(e => e.type === 'section' && detach(e, seen));
          };
          this.structure = this.structure.filter(s => s.id !== section.id);
          this.structure.forEach(s => detach(s));
          if (!sectionContainsSection(host, section)) host.elements.push(section);
          return;
        }
        section.elements.splice(i, 1);
        host.elements.push(el);
      });
    });

    // The home (top-level section) of every top-level root present in the layout
    const rootHomeSection = new Map();
    // Reserve homes for explicit group sections before inferring homes from
    // their contents. Otherwise an earlier stale top-level section containing
    // a group child can claim the root first and keep that child outside the
    // designated group template on every sync.
    eachDesignated(groupSection => {
      const groupRoot = dataBlocks.find(b => b.id === groupSection.groupRootBlockId);
      if (!groupRoot || groupRoot.group_root !== '') return;
      const topSection = this.structure.find(section => sectionContainsSection(section, groupSection));
      if (topSection && !rootHomeSection.has(groupRoot.id)) {
        rootHomeSection.set(groupRoot.id, topSection);
      }
    });
    this.structure.forEach(section => {
      const first = firstBlockOf(section);
      if (!first) return;
      // A designated group section is the canonical home of ITS OWN root only
      // (mapped above): the section of a SUBGROUP can never become the parent
      // root's home, or the parent's content would be placed inside the
      // subgroup's own template (inverted hierarchy, parent group left empty)
      if (section.isGroupSection) return;
      const ownerRootId = topRootIdOf(first);
      if (ownerRootId && !rootHomeSection.has(ownerRootId)) rootHomeSection.set(ownerRootId, section);
    });

    // Moves an EXISTING designated group section into the destination template
    // and returns it. Used when a block that already had its own top-level
    // group section is linked into another group: the section must MOVE inside
    // the parent (identity and its own template are preserved, so nothing is
    // rebuilt), instead of leaving a stale duplicate behind.
    // Detaches a section from wherever it hangs (top level or any nesting
    // level), keeping its own subtree intact
    const detachSection = (section) => {
      if (!section) return;
      this.structure = this.structure.filter(s => s && s.id !== section.id);
      const dropFrom = (parent, seen) => {
        if (!parent || !parent.elements || seen.has(parent.id)) return false;
        seen.add(parent.id);
        const idx = parent.elements.findIndex(el => el && el.id === section.id);
        if (idx >= 0) { parent.elements.splice(idx, 1); return true; }
        return parent.elements.some(el => el.type === 'section' && dropFrom(el, seen));
      };
      this.structure.forEach(s => dropFrom(s, new Set()));
    };
    const moveSectionTo = (section, destTemplate) => {
      if (!section || !destTemplate || section === destTemplate) return null;
      if (findDesignatedSection(section.groupRootBlockId, destTemplate) === section) return section;
      // Refuse to move a section into its own subtree: that would detach it from
      // the tree instead of relocating it
      const isInside = (root, target, seen = new Set()) => {
        if (!root || seen.has(root)) return false;
        seen.add(root);
        return root === target
          || (root.elements || []).some((el) => el.type === 'section' && isInside(el, target, seen));
      };
      if (isInside(section, destTemplate)) return null;
      // Drop it from wherever it currently hangs (top level or another section)
      detachSection(section);
      destTemplate.elements.push(section);
      return section;
    };

    // Creates (once) the home top-level section of a root block
    const ensureRootHome = (rootBlock, afterSection = null) => {
      let home = rootHomeSection.get(rootBlock.id);
      if (home) return home;
      const groupHead = isGroupHead(rootBlock);
      if (groupHead) {
        // Group sections are designated: kind 'group' + the reference to
        // their root block; they hold the group name but do NOT display the title
        home = new stic_AwfLayoutGroupSection({
          title: groupSectionTitle(rootBlock),
          groupRootBlockId: rootBlock.id,
        });
        home.showTitle = !rootBlock.is_optional; // optional groups hide their title by default
      } else {
        home = new stic_AwfLayoutSection({ title: rootBlock.text });
      }
      rootHomeSection.set(rootBlock.id, home);
      newSectionsForRoots.push({ section: home, afterSection, rootId: rootBlock.id });
      return home;
    };

    // Move an existing subgroup home into its parent instead of keeping a stale top-level copy.
    const moveExistingHomeToParent = (rootBlock, parentGroupSection) => {
      if (!parentGroupSection) return null;
      // The destination template must exist before moving the subgroup.
      let parentTemplate = findGroupTemplate(parentGroupSection);
      if (!parentTemplate) {
        const parentBlock = dataBlocks.find(b => b.id === parentGroupSection.groupRootBlockId);
        parentTemplate = ensureGroupTemplate(parentGroupSection, parentBlock);
      }
      if (!parentTemplate) return null;
      // The group section that currently represents the subgroup: its top-level
      // home, or the one already designated anywhere in the tree
      const existing = rootHomeSection.get(rootBlock.id)
        || this.structure.find((s) => s.isGroupSection && s.groupRootBlockId === rootBlock.id)
        || (() => {
          let hit = null;
          this.structure.forEach((s) => { if (!hit) hit = findDesignatedSection(rootBlock.id, s); });
          return hit;
        })();
      if (existing && moveSectionTo(existing, parentTemplate)) {
        rootHomeSection.set(rootBlock.id, existing);
        return existing;
      }
      return null;
    };

    // ---- 3. Extraction: a block whose top-level root is not the section's owner is
    //         moved to its root's home (covers ungrouped blocks and re-grouping).
    //         Blocks already inside the right group section keep their nested position.
    //         A block only stays when this top-level section IS the canonical home of
    //         its root (a misplaced/duplicate section loses its blocks to the home).
    // Elements re-homed into the very section being processed (or into one of its
    // ancestors, whose `survivors` assignment runs later) are tracked per TARGET
    // section, so the `survivors` rewrite neither wipes them nor keeps a copy in
    // the section they were moved out of.
    const pushedInto = new Map();
    const notePush = (host, el) => {
      if (!pushedInto.has(host)) pushedInto.set(host, new Set());
      pushedInto.get(host).add(el);
    };
    const processTopSection = (topSection, ownerRootId) => {
      const ownerBlock = ownerRootId ? dataBlocks.find(b => b.id === ownerRootId) : null;
      const sectionIsGroup = !!ownerBlock && isGroupHead(ownerBlock);
      const isCanonicalHome = rootHomeSection.get(ownerRootId) === topSection;
      const processSection = (section) => {
        const survivors = [];
        section.elements.forEach(el => {
          if (el.type === 'section') { processSection(el); survivors.push(el); return; }
          if (el.type !== 'datablock') { survivors.push(el); return; }
          const block = dataBlocks.find(b => b.id === el.ref_id);
          if (!block) { survivors.push(el); return; }
          const r = topRootIdOf(block);
          // A member of a NESTED subgroup keeps its nested position ONLY when
          // it already lives inside its DIRECT head's designated section: one
          // still sitting in an ancestor's template (placed there before the
          // subgroup existed, e.g. after undoing and re-forming subgroups) must
          // MOVE into the subgroup — it renders and posts per (ancestor,
          // subgroup) instance pair, not per ancestor instance.
          const directHead = (block.group_root && block.group_root !== block.id)
            ? dataBlocks.find(b => b.id === block.group_root) : null;
          const headIsNested = !!(directHead && directHead.group_root && directHead.group_root !== directHead.id);
          const nestedHomeOk = () => {
            if (!headIsNested) return true;
            const sub = findDesignated(directHead.id);
            return !!sub && sectionContainsSection(sub, section);
          };
          if (r === ownerRootId && isCanonicalHome && nestedHomeOk()) { survivors.push(el); return; } // Own member/root in its home: stays

          const rootBlock = dataBlocks.find(b => b.id === r);
          if (!rootBlock) { survivors.push(el); return; }

          // Standalone blocks in a standalone (non-group) section stay: shared manual sections
          if (!sectionIsGroup && r === block.id && !isGroupHead(block)) { survivors.push(el); return; }

          // The block is a SUBGROUP of another group: its own group section must live
          // inside THAT group's template. If it already had one of its own at
          // top level, MOVE it instead of homing it there (which would leave the
          // group rendered twice). The parent's designated section — created
          // with its template when it does not exist yet — is the destination.
          const parentRootId = topRootIdOf(block);
          if (isGroupHead(block) && parentRootId !== block.id) {
            let parentGroupSection = findDesignated(parentRootId);
            if (!parentGroupSection) parentGroupSection = ensureRootHome(rootBlock, topSection);
            const moved = moveExistingHomeToParent(block, parentGroupSection);
            // The move relocated the whole group section, so this element
            // travelled with it: it stays where it is instead of being pulled
            // out and re-pushed (which would blank the group template).
            if (moved && treeContainsElement(moved, el)) { survivors.push(el); return; }
          }

          // Move the element to its top root's home (its own nested section when
          // the home is a group section, or the standalone section itself)
          const home = ensureRootHome(rootBlock, topSection);
          const host = isGroupHead(rootBlock) ? blockHostSection(home, block) : home;
          // Already homed here: keeping it avoids a duplicated element
          if (host === section) { survivors.push(el); return; }
          host.elements.push(el);
          notePush(host, el);
        });
        const kept = new Set(survivors);
        const pushed = pushedInto.get(section) || new Set();
        section.elements = section.elements.filter((el) => kept.has(el) || pushed.has(el));
      };
      processSection(topSection);
    };
    this.structure.forEach(section => {
      const first = firstBlockOf(section);
      const ownerRootId = first ? topRootIdOf(first) : null;
      if (ownerRootId === null) return; // Empty section (user structure): nothing to reassign
      processTopSection(section, ownerRootId);
    });

    // ---- 4. Normalize each group's container and instance-template child ----
    // EVERY designated group section, top level AND nested (any depth),
    // in tree order: the parent group's template is always normalized (and
    // therefore exists) before the subgroups nested inside it. Idempotent: it is
    // re-run after the orphan pass, which places content into these sections.
    const normalizeGroupSections = () => {
      const designatedSections = [];
      eachDesignated(s => designatedSections.push(s));
      designatedSections.forEach(section => {
        const rootBlock = dataBlocks.find(b => b.id === section.groupRootBlockId);

      // e) FIRST: wrap group content in one instance-template child.
      //    Its title supplies instance labels ("Template #N" / "Template").
      //    Compare elements by id: Alpine proxies make reference identity
      //    unreliable and reference comparison can create self-nesting cycles.
      const template = ensureGroupTemplate(section, rootBlock);
      // The element template is an internal wrapper; its chrome is
      // DERIVED from the group on every sync:
      //  - containerType: tabs parent -> 'tab_item' pane; accordion parent ->
      //    'accordion_item'; otherwise 'card' (the repeating "Elements" section
      //    is shown with border + title)
      //  - showTitle: ALWAYS true (it names the instances / tab panes)
      //  - subtitle: ELIMINATED (the group subtitle carries the help text)
      //  - collapsibility: stacked cards (panel/card) follow the group's
      //    isCollapsible/isCollapsed; tabs/accordion items never collapse
      //    individually
      const groupIsTabs = section.containerType === 'panel_tabs' || section.containerType === 'card_tabs';
      const groupIsAccordion = section.containerType === 'panel_accordion' || section.containerType === 'card_accordion';
      const groupIsTabbed = groupIsTabs || groupIsAccordion;
      template.containerType = groupIsTabs ? 'tab_item' : (groupIsAccordion ? 'accordion_item' : 'card');
      template.showTitle = true;
      template.subtitle = '';
      template.isCollapsible = groupIsTabbed ? false : !!section.isCollapsible;
      template.isCollapsed = (!groupIsTabbed && section.isCollapsible) ? !!section.isCollapsed : false;
      // The template title IS the group root's element_singular_name (defined in
      // step 2): the single source of truth, refreshed on every sync (no user
      // "custom title" flag on the template any more). Defaults to the root
      // block's text when unset.
      if (rootBlock && !rootBlock.element_singular_name) rootBlock.element_singular_name = rootBlock.text;
      template.title = groupTemplateTitle(rootBlock);
      const outsideElements = section.elements.filter(el => el.id !== template.id);
      if (outsideElements.length > 0) {
        section.elements = [template];
        template.elements = [...template.elements.filter(t => t.id !== template.id), ...outsideElements];
      }

      // a) direct block elements (inside the template) -> their own nested
      //    host section (titled with the block text)
      const directBlocks = template.elements.filter(el => el.type === 'datablock');
      if (directBlocks.length > 0) {
        template.elements = template.elements.filter(el => el.type !== 'datablock');
        directBlocks.forEach(el => {
          const block = dataBlocks.find(b => b.id === el.ref_id);
          if (block) blockHostSection(section, block).elements.push(el);
          else template.elements.push(el);
        });
      }

      // b) UNTITLED nested sections (inside the template) are auto-generated
      //    containers of previous versions: their blocks are distributed to
      //    their own sections and the (now empty) untitled section is removed.
      //    Titled nested sections are user structure: always preserved.
      [...template.elements].forEach(el => {
        if (el.type !== 'section' || el.title) return;
        const innerBlocks = el.elements.filter(e => e.type === 'datablock');
        el.elements = el.elements.filter(e => e.type !== 'datablock');
        innerBlocks.forEach(blockEl => {
          const block = dataBlocks.find(b => b.id === blockEl.ref_id);
          if (block) blockHostSection(section, block).elements.push(blockEl);
          else el.elements.push(blockEl);
        });
        if (el.elements.length === 0) template.elements.splice(template.elements.indexOf(el), 1);
      });

      // c) remove EMPTY auto-generated host sections (inside the template):
      //    untitled ones, or ones titled with the text of any data block.
      //    User-created sections are always preserved.
      const blockTexts = new Set(dataBlocks.map(b => b.text));
      [...template.elements].forEach(el => {
        if (el.type !== 'section' || el.elements.length > 0) return;
        if (!el.title || blockTexts.has(el.title)) {
          template.elements.splice(template.elements.indexOf(el), 1);
        }
      });

      // d) the group root's host section always comes first (inside the template)
        if (rootBlock) {
          const rootNested = template.elements.find(el => el.type === 'section'
            && el.elements.some(e => e.ref_id === rootBlock.id));
          if (rootNested && template.elements[0] !== rootNested) {
            template.elements = [rootNested, ...template.elements.filter(e => e !== rootNested)];
          }
        }

      // e) Spec (2026-10-08): the group's CONTENT sections (one per data block,
      //    inside the template) default to PANEL (the repeating "Elements"
      //    TEMPLATE above carries the border + title). They are NOT forced on
      //    every sync: with SEVERAL content sections the user may change their
      //    containerType in the wizard (new hosts are created as 'panel' by
      //    blockHostSection()).
      //    When the group has exactly ONE content section, that section is fully
      //    derived: it hides its title (the instance label already names it), is
      //    a panel, and the singular record name defaults to its title (e.g. a
      //    repeatable "Document" group labels its instances "Document",
      //    "Document #2", ...). The wizard hides its config button (nothing to
      //    configure). Designated subgroup hosts keep their own group chrome.
      const contentSections = template.elements.filter(el => el.type === 'section');
      if (contentSections.length === 1 && !contentSections[0].isGroupSection) {
        const only = contentSections[0];
        only.containerType = 'panel';
        only.showTitle = false;
      }
      });
    };
    normalizeGroupSections();

    // ---- 5. Orphans: renderable blocks not yet present in the layout ----
    dataBlocks.forEach(block => {
      if (placedBlockIds.has(block.id)) return;
      if (!isRenderable(block)) return;
      const r = topRootIdOf(block);
      const rootBlock = dataBlocks.find(b => b.id === r);
      if (!rootBlock) return;

      if (r === block.id) {
        // Root block: gets its own top-level section
        const home = ensureRootHome(rootBlock);
        const host = isGroupHead(rootBlock) ? blockHostSection(home, block) : home;
        host.elements.push(new stic_AwfLayoutElement({ type: 'datablock', ref_id: block.id }));
        placedBlockIds.add(block.id);
        // Group heads: each descendant gets its own nested section as well
        if (isGroupHead(block)) {
          block.getDescendants(dataBlocks).forEach(child => {
            if (placedBlockIds.has(child.id) || !isRenderable(child)) return;
            blockHostSection(home, child).elements.push(new stic_AwfLayoutElement({ type: 'datablock', ref_id: child.id }));
            placedBlockIds.add(child.id);
          });
        }
      } else {
        // Child block: its own nested section inside the group section; the group
        // root (if not placed yet) goes first, into its own nested section
        const home = ensureRootHome(rootBlock);
        const rootHost = blockHostSection(home, rootBlock);
        if (!placedBlockIds.has(rootBlock.id) && !rootHost.elements.some(e => e.type === 'datablock' && e.ref_id === rootBlock.id)) {
          rootHost.elements.unshift(new stic_AwfLayoutElement({ type: 'datablock', ref_id: rootBlock.id }));
          placedBlockIds.add(rootBlock.id);
        }
        blockHostSection(home, block).elements.push(new stic_AwfLayoutElement({ type: 'datablock', ref_id: block.id }));
        placedBlockIds.add(block.id);
      }
    });

    // ---- 5b. Remove EMPTY top-level auto-sections: untitled ones or ones titled
    //          with the text of a data block whose block is no longer inside
    //          (e.g. the block joined a group). Group sections and user-renamed
    //          sections always stay.
    const allBlockTexts = new Set(dataBlocks.map(b => b.text));
    this.structure = this.structure.filter(s => {
      if (s.elements.length > 0) return true;
      if (s.isGroupSection) return true;
      return !(allBlockTexts.has(s.title) && !s.is_custom_title);
    });

    // ---- 6. Insert new homes after their source section or append them. ----
    const structureIndexOfId = (id) => this.structure.findIndex(s => s && s.id === id);
    const insertionsBySource = new Map();
    const appendedSections = [];
    newSectionsForRoots.forEach(({ section, afterSection }) => {
      if (section && structureIndexOfId(section.id) >= 0) return; // Group homes were pushed by the designation pass
      if (afterSection && structureIndexOfId(afterSection.id) >= 0) {
        if (!insertionsBySource.has(afterSection)) insertionsBySource.set(afterSection, []);
        insertionsBySource.get(afterSection).push(section);
      } else {
        appendedSections.push(section);
      }
    });
    insertionsBySource.forEach((sections, afterSection) => {
      const idx = structureIndexOfId(afterSection.id);
      if (idx < 0) return;
      this.structure.splice(idx + 1, 0, ...sections);
    });
    appendedSections.forEach(s => this.structure.push(s));

    // ---- 6b. Order newly created homes by data_blocks without moving user sections. ----
    const defaultHomeRootById = new Map();
    newSectionsForRoots.forEach(({ section, afterSection, rootId }) => {
      if (afterSection || !section || section.id == null) return;
      if (!this.structure.some(s => s && s.id === section.id)) return;
      if (!defaultHomeRootById.has(section.id)) defaultHomeRootById.set(section.id, rootId);
    });
    if (defaultHomeRootById.size > 1) {
      const orderOf = (section) => {
        const i = dataBlocks.findIndex(b => b.id === defaultHomeRootById.get(section.id));
        return i === -1 ? Number.MAX_SAFE_INTEGER : i;
      };
      const positions = [];
      this.structure.forEach((s, i) => { if (s && defaultHomeRootById.has(s.id)) positions.push(i); });
      // One slot per created id → the write-back below is a bijection
      if (positions.length === defaultHomeRootById.size) {
        const sorted = positions.map(i => this.structure[i]).sort((a, b) => orderOf(a) - orderOf(b));
        positions.forEach((pos, i) => { this.structure[pos] = sorted[i]; });
      }
    }

    // Re-normalize: the extraction/orphan passes above create the group sections
    // of blocks that became roots or members (and place block elements inside
    // them), so every designated group section — including the ones inserted just
    // now — gets its element template and its per-block host sections.
    normalizeGroupSections();

    // ---- 7. Group sections take the group name (unless manually customized).
    //         NESTED group sections included: a renamed subgroup must refresh
    //         its section title too, or the form would keep showing the old
    //         group name. Title VISIBILITY is never forced here: it is a
    //         default set when the section is created (hidden when the group
    //         is optional) and afterwards belongs to the user's choice ----
    eachDesignated(section => {
      const owner = dataBlocks.find(b => b.id === section.groupRootBlockId);
      if (owner && !section.is_custom_title) {
        section.title = groupSectionTitle(owner);
      }
    });

    // ---- 8. Tabs/accordion containers hold ONLY sections: group any direct
    //         non-section elements into a new child pane/item,
    //         recursively. Their inner sections are ALWAYS the matching item
    //         type ('tab_item' / 'accordion_item'), and an item ALWAYS shows
    //         its title (it IS the tab label / accordion header) ----
    const isTabsContainerType = (ct) => ct === 'card_tabs' || ct === 'panel_tabs';
    const isAccordionContainerType = (ct) => ct === 'card_accordion' || ct === 'panel_accordion';
    const normalizeContainerSections = (section) => {
      const ct = section.containerType;
      const isTabs = isTabsContainerType(ct);
      const isAccordion = isAccordionContainerType(ct);
      // A pane/item ALWAYS shows its title (the wizard hides the switch for it,
      // so a stored false would be uneditable): forced to the canonical true
      if ((ct === 'tab_item' || ct === 'accordion_item') && section.showTitle !== true) section.showTitle = true;
      // Direct non-section elements become a synthetic trailing pane/item
      if ((isTabs || isAccordion) && section.elements.some(el => el.type !== 'section')) {
        const item = new stic_AwfLayoutSection({ title: utils.translate('LBL_SECTION_NO_TITLE') });
        item.containerType = isAccordion ? 'accordion_item' : 'tab_item';
        item.showTitle = true;
        item.elements = section.elements.filter(el => el.type !== 'section');
        section.elements = section.elements.filter(el => el.type === 'section');
        section.elements.push(item);
      }
      // An accordion container's inner sections are ALWAYS accordion_item
      if (isAccordion) {
        section.elements.forEach(el => {
          if (el.type === 'section' && el.containerType !== 'accordion_item') {
            el.containerType = 'accordion_item';
            el.showTitle = true;
          }
        });
      }
      // Empty tabs/accordion containers need one item to render.
      if ((isTabs || isAccordion) && !section.elements.some(el => el.type === 'section')) {
        const item = new stic_AwfLayoutSection({ title: utils.translate('LBL_SECTION_NO_TITLE') });
        item.containerType = isAccordion ? 'accordion_item' : 'tab_item';
        item.showTitle = true;
        section.elements.push(item);
      }
      section.elements.forEach(el => {
        if (el.type === 'section') normalizeContainerSections(el);
      });
    };
    this.structure.forEach(normalizeContainerSections);

    // ---- 8b. Move grouped elements back into their own instance-loop home. ----
    const designatedById = new Map();  // groupRootId -> its designated group section
    const indexLayout = (section) => {
      for (const el of section.elements) {
        if (el.type === 'section') {
          if (el.kind === 'group' && el.groupRootBlockId && !designatedById.has(el.groupRootBlockId)) {
            designatedById.set(el.groupRootBlockId, el);
          }
          indexLayout(el);
        }
      }
    };
    this.structure.forEach(indexLayout);

    const misplaced = [];
    const heal = (section) => {
      const keep = [];
      for (const el of section.elements) {
        if (el.type === 'section') { heal(el); keep.push(el); continue; }
        if (el.type !== 'datablock' && el.type !== 'field') { keep.push(el); continue; }
        const block = dataBlocks.find(b => b.id === el.ref_id);
        if (!block) { keep.push(el); continue; }
        const rootId = topRootIdOf(block);
        if (!rootId) { keep.push(el); continue; }   // Standalone block: placement is user structure
        let dest = null;
        const ownDesignated = designatedById.get(block.id) || null;
        if (el.type === 'datablock') {
          // The WHOLE element is the home when it already sits inside the
          // block's own scope (its designated subtree for heads, the root
          // group subtree for plain members)
          if (!ownDesignated || sectionContainsSection(ownDesignated, section)) { keep.push(el); continue; }
        } else {
          // Field fragment: must render inside its block's instance loop —
          // inside its block's own designated subtree. Ambiguous placements
          // (no designated subtree for the block) stay untouched.
          if (!ownDesignated || sectionContainsSection(ownDesignated, section)) { keep.push(el); continue; }
        }
        // Destination: the innermost section WITHIN the block's own designated
        // subtree that already holds elements of the block (co-locate), else
        // its element template, else the designated section itself.
        let inner = null;
        const findInner = (w) => {
          if (inner) return;
          for (const e of (w.elements || [])) {
            if (e !== el && (e.type === 'datablock' || e.type === 'field') && e.ref_id === block.id) { inner = w; return; }
            if (e.type === 'section') findInner(e);
          }
        };
        findInner(ownDesignated);
        dest = inner || (ownDesignated.elements || []).find(e => e.type === 'section' && e.groupTemplate === true) || ownDesignated;
        if (dest === section || sectionContainsSection(dest, section)) { keep.push(el); continue; }
        misplaced.push({ el, dest });
      }
      section.elements = keep;
    };
    this.structure.forEach(heal);
    misplaced.forEach(({ el, dest }) => dest.elements.push(el));

    // ---- 9. Ensure unique section ids required by Alpine x-for keys. ----
    this.ensureUniqueSectionIds();
  }

  /**
   * Collapses duplicate section references and assigns ids to collisions.
   */
  ensureUniqueSectionIds() {
    const seenRefs = new Set();
    const seenIds = new Set();

    const visit = (section) => {
      if (!section || seenRefs.has(section)) return;
      seenRefs.add(section);
      if (section.id == null || seenIds.has(section.id)) section.id = utils.newId('sect');
      seenIds.add(section.id);
      (section.elements || []).forEach(el => { if (el && el.type === 'section') visit(el); });
    };
    this.structure = this.structure.filter(section => {
      if (!section) return false;
      if (seenRefs.has(section)) return false;
      visit(section);
      return true;
    });
  }

  _addSectionWithBlock(block) {
    const section = new stic_AwfLayoutSection({
      title: block.text, 
    });
    
    const element = new stic_AwfLayoutElement({
      type: 'datablock',
      ref_id: block.id
    });

    section.elements.push(element);
    this.structure.push(section);
  }

  addSection(title) {
    this.structure.push(new stic_AwfLayoutSection({ title: title }));
  }
}

class stic_AwfTheme {
  constructor(data = {}) {
    Object.assign(this, {
      primary_color: STIC.mainThemeColor ?? '#0d6efd',  // Default corporate color
      page_bg_color: '#f8f9fa',  // Page background (very light gray)
      form_bg_color: '#ffffff',  // Form background (white)

      border_radius_container: 10, // Rounding for containers in px (10px). Range: [0..40]
      border_radius_controls: 4,   // Rounding for containers in px (4px). Range: [0..20]

      text_color: '#212529',     // Text color (dark gray)
      border_color: '#dee2e6',   // Border color (light gray)
      border_width: 1,             // Border width in px

      floating_labels: true,       // Indicates if floating labels will be used in the controls (true)
      
      // Typography
      font_family: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif",

      font_size: 16,               // Font size in px.
      form_width: '800px',         // Maximum width of the form. String to allow %, px, rem
      shadow_intensity: 'normal',  // Shadow intensity: 'none', 'light', 'normal', 'heavy'
      
      // Structure (Grid)
      sections_per_row: 1,         // Sections per row (1, 2 or 3)
      fields_per_row: 2,           // Fields per row (1, 2, 3 or 4)

      field_spacing: '1rem',       // Spacing between fields
      equal_height_sections: true, // Indicates if sections will have the same height
      label_weight_bold: false,    // Bold in the labels
      submit_full_width: false,    // Full width of the submit button
      input_style: 'standard',     // Style of the fields: 'standard', 'flat', 'filled'
    });

    // 2. Overwrite with data
    Object.assign(this, data);
  }

  static shadow_intensity_in_formList(asString = false){
    return utils.getList("stic_awf_forms_layout_theme_shadow_intensity_list", asString);
  }
  get shadow_intensity_in_formText(){
    return stic_AwfTheme.shadow_intensity_in_formList().find(i => i.id == this.shadow_intensity)?.text;  
  }

  static input_style_in_formList(asString = false){
    return utils.getList("stic_awf_forms_layout_theme_input_style_list", asString);
  }
  get input_style_in_formText(){
    return stic_AwfTheme.input_style_in_formList().find(i => i.id == this.input_style)?.text;  
  }

  static form_width_in_formList(asString = false){
    return utils.getList("stic_awf_forms_layout_theme_form_width_list", asString);
  }
  get form_width_in_formText(){
    return stic_AwfTheme.form_width_in_formList().find(i => i.id == this.form_width)?.text;  
  }

  static field_spacing_in_formList(asString = false){
    return utils.getList("stic_awf_forms_layout_theme_field_spacing_list", asString);
  }
  get field_spacing_in_formText(){
    return stic_AwfTheme.field_spacing_in_formList().find(i => i.id == this.field_spacing)?.text;  
  }
}

/**
 * Defines a base visual node (container or element)
 */
class stic_AwfLayoutNode {
  constructor(data = {}) {
    this.id = data.id || utils.newId('node');
    this.type = data.type || 'datablock';
  }
}

/**
 * Defines a visual container
 */
class stic_AwfLayoutSection extends stic_AwfLayoutNode {
  constructor(data = {}) {
    super(data);
    Object.assign(this, {
      id: utils.newId('sect'), // ID of the section
      type: 'section',

      title: "",               // Title to display
      subtitle: "",            // Subtitle to display
      showTitle: true,         // Indicates if the title will be shown
      is_custom_title: false,  // Manual title override preserved by sync
      isCollapsible: false,    // Indicates if the section can be collapsed
      isCollapsed: false,      // Indicates if the section will appear initially collapsed

      toggle_label: '',        // Label for the "include instance data" toggle switch
      add_button_label: '',    // Label for the "add new instance" button
      remove_button_label: '', // Label for the "remove instance" button
      
      containerType: 'panel',  // panel/card, tabs/accordion, or item pane
      elements: [],            // Can contain instances of stic_AwfLayoutElement or stic_AwfLayoutSection

      kind: '',                // Section kind: '' (plain) or 'group' (represents a data-block group)
      groupRootBlockId: '',    // For group sections: the ID of the group's root data block
    });

    Object.assign(this, data);

    this.elements = (data.elements || []).map(e => stic_AwfLayoutSection.fromData(e, false));
  }

  // Creates the matching layout node subclass.
  static fromData(e, topLevel = true) {
    if (e.type === 'section' || Array.isArray(e.elements) || (topLevel && e.kind === 'group')) {
      // Group designations are valid at ANY depth (a group section moved into
      // another section, e.g. inside a tabs container): never stripped on load
      if (e.kind === 'group') return new stic_AwfLayoutGroupSection(e);
      const sectionData = topLevel ? e : Object.assign({}, e, { kind: '', groupRootBlockId: '' });
      return new stic_AwfLayoutSection(sectionData);
    }
    return new stic_AwfLayoutElement(e);
  }

  // Whether this section represents a data-block group
  get isGroupSection() { return this.kind === 'group'; }

  // For group sections: the group's root data block (or null)
  getGroupBlock(dataBlocks) {
    if (this.kind !== 'group') return null;
    return dataBlocks.find(b => b.id === this.groupRootBlockId) || null;
  }

  static containerType_in_formList(asString = false){
    return utils.getList("stic_awf_forms_layout_structure_container_type_list", asString);
  }
  get containerType_in_formText(){
    return stic_AwfLayoutSection.containerType_in_formList().find(i => i.id == this.containerType)?.text;
  }
}

/**
 * Represents a data-block group at the top level or inside another group.
 * It owns the instance loop and keeps an explicit group-root reference so
 * content moves and unbundling do not change its identity.
 */
class stic_AwfLayoutGroupSection extends stic_AwfLayoutSection {
  constructor(data = {}) {
    super(data);
    this.kind = 'group';
    this.groupRootBlockId = data.groupRootBlockId || '';
  }
}

/**
 * Element inside a visual container
 */
class stic_AwfLayoutElement extends stic_AwfLayoutNode {
  constructor(data = {}) {
    super(data);
    Object.assign(this, {
      id: utils.newId('el'),  // ID of the element

      type: 'datablock',      // Element type: 'datablock', 'field'
      ref_id: '',             // Reference Data block ID (the ID of the stic_AwfDataBlock)
      field_name: '',         // Name of the field (for field elements)
    });

    Object.assign(this, data);
  }
}

class stic_AwfConfiguration {
  constructor(data = {}) {
    // 1. Set default values
    Object.assign(this, {
      data_blocks: [],          // The Data Blocks
      flows: [],                // The Action Flows
      layout: new stic_AwfLayout(), // The Layout

      _lastDataBlocksHash: "",  // Internal hash to control changes in data blocks
    });

    // 2. Overwrite with provided data
    Object.assign(this, data);

    // 3. Map sub-objects and arrays to their classes
    this.data_blocks = (data.data_blocks || this.data_blocks).map(d => new stic_AwfDataBlock(d));
    this.flows = (data.flows || this.flows).map(d => new stic_AwfFlow(d));
    this.layout = new stic_AwfLayout(data.layout || {})

    // 4. Ensure default objects
    this._ensureDefaultDataBlocks();
    this._ensureDefaultFlows();
    this._ensureDefaultLayout();

    // 5. Backward compatibility: migrate relationships stored in the pre-2.11.0
    // format (relate fields with value_type = 'dataBlock') into the new
    // data_blocks[].relationships array.
    this._migrateLegacyRelationships();
  }
  static fromJSON(jsonString){
    const config = new stic_AwfConfiguration(JSON.parse(jsonString));
    config._lastDataBlocksHash = config._migratedLegacy ? '' : config._computeDataBlocksHash();
    delete config._migratedLegacy;
    
    return config;
  }

  /**
   * Generates a simple hash/string representation of the DataBlocks.
   * Used to detect changes in structure that require Action regeneration.
   */
  _computeDataBlocksHash() {
    return JSON.stringify(this.data_blocks);
  }

  /**
   * Ensures internal consistency before saving.
   * Checks if DataBlocks have changed before triggering regeneration.
   */
  prepareForSave() {
    const currentHash = this._computeDataBlocksHash();

    // Only regenerate actions if the hash has changed since last time
    if (currentHash !== this._lastDataBlocksHash) {
      this.regenerateAutomaticActions();
        
      // Update the known hash
      this._lastDataBlocksHash = currentHash;
    }

    // Reconcile the router on every save — covers option visibility changes made in the customize-options modal
    this.reconcilePaymentActions();
  }

  toJSONString() {
    // Check for changes and regenerate if needed
    this.prepareForSave();

    const clone = JSON.parse(JSON.stringify(this));

    // Delete internal properties
    delete clone._lastDataBlocksHash;

    if (clone.layout) {
        clone.layout.header_html = utils.toBase64(clone.layout.header_html);
        clone.layout.footer_html = utils.toBase64(clone.layout.footer_html);
        if (clone.layout.custom_css) clone.layout.custom_css = utils.toBase64(clone.layout.custom_css);
        if (clone.layout.custom_js) clone.layout.custom_js = utils.toBase64(clone.layout.custom_js);
    }
    return JSON.stringify(clone);
  }

  _ensureDefaultDataBlocks() {
    // No default DataBlocks!
  }
  _ensureDefaultFlows() {
    // Check exists Main Flow
    if (!this.flows.some(f => f.id == '0')) {
      this.flows.push(new stic_AwfFlow({ id: 0, name: "main", label: "LBL_FLOW_MAIN" }));
    }

    // Check exists OnError Flow
    if (!this.flows.some(f => f.id == '-1')) {
      this.flows.push(new stic_AwfFlow({ id: -1, name: "onError", label: "LBL_FLOW_ONERROR" }));
    }
    
    // Check exists Receipt Flow
    if (!this.flows.some(f => f.id == '1')) {
      this.flows.push(new stic_AwfFlow({ id: 1, name: "receipt", label: "LBL_FLOW_RECEIPT" }));
    }

    // Sort flows: Receipt, Main, Error
    this.flows.sort((a, b) => {
        const order = { '1': 0, '0': 1, '-1': 2 }; // Receipt -> Main -> Error
        return (order[a.id] ?? 99) - (order[b.id] ?? 99);
    });
  }
  _ensureDefaultLayout() {
    // No default Layout!!
  }

  /**
   * Backward compatibility migration.
   * Before SinergiaCRM 2.11.0, block-to-block relationships were stored implicitly
   * by adding a relate field with value_type = 'dataBlock' to the origin data block.
   * From 2.11.0 onwards, relationships are stored explicitly in
   * data_blocks[].relationships and are used by getAllDataBlockRelationships() and
   * regenerateAutomaticActions().
   *
   * This method detects the old-style relate fields and recreates the relationship
   * entries in the new format, so pre-2.11.0 forms keep working when edited.
   */
  _migrateLegacyRelationships() {
    if (!this.data_blocks || this.data_blocks.length === 0) {
      return;
    }
    if (!STIC?.enabledModules) {
      return;
    }

    this.data_blocks.forEach(block => {
      if (!block.module || !block.fields) {
        return;
      }

      const moduleInfo = block.getModuleInformation();
      if (!moduleInfo || !moduleInfo.fields) {
        return;
      }

      const orphanFieldsToRemove = [];
      block.fields.forEach(field => {
        // Only old-style relationship fields point to another data block
        if (field.type !== 'relate' || field.value_type !== 'dataBlock' || !field.value) {
          return;
        }

        const relatedBlockId = field.value;
        const relatedBlock = this.data_blocks.find(b => b.id === relatedBlockId);
        if (!relatedBlock) {
          return;
        }

        // Resolve the relationship name from the module metadata
        // For M-N relate fields with non-db id_name (e.g. Calls.contact_name),
        // fieldInfo.options is empty, so fall back to resolving via fieldInfo.link_name.
        const fieldInfo = moduleInfo.fields[field.name];
        let relName = fieldInfo?.options;
        const isNonDbRelate = !relName && !!fieldInfo?.link_name;
        if (!relName && fieldInfo?.link_name && moduleInfo.relationships) {
          const matchedRel = Object.values(moduleInfo.relationships).find(r => r.link_name === fieldInfo.link_name);
          relName = matchedRel?.name || '';
        }
        if (!relName) {
          return;
        }
        if (isNonDbRelate) {
          orphanFieldsToRemove.push(field);
        }

        // Skip if the relationship has already been migrated in either direction
        const alreadyExists =
          block.relationships.some(
            r => r.name === relName && r.related_datablock_id === relatedBlockId
          ) ||
          relatedBlock.relationships.some(
            r => r.name === relName && r.related_datablock_id === block.id
          );
        if (alreadyExists) {
          return;
        }

        // Ensure the field has a readable text value
        if (!field.value_text) {
          field.value_text = relatedBlock.text;
        }

        // Use the existing relationship creation logic to add entries on both sides,
        // set initiator_id / role and create/update the relate field consistently.
        this.addDataBlockRelationship(block.id, relName, relatedBlockId, '');
        this._migratedLegacy = true;
      });

      orphanFieldsToRemove.forEach(orphanField => {
        if (orphanField.required) {
          orphanField.value = '';
          orphanField.value_text = '';
          orphanField.value_type = 'fixed';
        } else {
          block.deleteField(orphanField.name);
        }
        this._migratedLegacy = true;
      });
    });
  }

  /**
   * Gets a suggested text for a new DataBlock for a module
   * @param {string} moduleName The module
   * @returns {string} The suggested text for a new DataBlock
   */
  suggestDataBlockText(moduleName) {
    let module = utils.getModuleInformation(moduleName);
    if (!module || !module.textSingular) {
      return "";
    }

    let text = module.textSingular;
    let index = 0;
    while(this.data_blocks.some((b) => b.text === text || b.name === name)) {
      index++;
      text = `${module.textSingular} ${index}`;
    }
    return text;
  }

  prepareProcessingMode(mode) { 
    if (mode == 'async') {
      // Remove terminal actions from main flow
      const mainFlow = this.flows.find(f => f.id == '0');
      if (mainFlow) {
        // Never silently delete the payment platform actions
        mainFlow.actions = mainFlow.actions.filter(a => !a.is_terminal || stic_AwfConfiguration.paymentActionNames().includes(a.name));
      }  
    }
  }

  /**
   * The concrete payment action class names. An action of the main flow is a
   * payment action iff its name is in this set — replaces the old single-class name checks.
   * Data source: STIC.paymentPlatforms, INJECTED by the server (view.edit.php from
   * PaymentUtils::platforms()) — the single source of truth is the PHP registry derived
   * from the concrete actions; the JS holds NO platform data.
   */
  static paymentActionNames() {
    if (typeof STIC === 'undefined' || !STIC.paymentPlatforms) return [];
    return STIC.paymentPlatforms.map(p => p.action);
  }

  /**
   * Whether an action name is one of the payment platform actions (template helper).
   */
  isPaymentActionName(name) {
    return stic_AwfConfiguration.paymentActionNames().includes(name);
  }

  /**
   * The platform a payment method value belongs to, or null for offline methods.
   */
  static platformForMethod(value) {
    const v = (value ?? '') + '';
    if (typeof STIC === 'undefined' || !STIC.paymentPlatforms) return null;
    return STIC.paymentPlatforms.find(p => p.prefixes.some(prefix => v === prefix || v.startsWith(prefix + '_'))) || null;
  }

  /**
   * Whether a payment method value is a GATEWAY type (belongs to an
   * external platform). Offline methods (transfer, cash, direct_debit...) return false.
   */
  static isGatewayTypeMethod(value) {
    return !!stic_AwfConfiguration.platformForMethod(value);
  }

  /**
   * Gets the payment actions (concrete platform action instances) of the main flow.
   * @returns {stic_AwfAction[]}
   */
  getPaymentActions() {
    const names = stic_AwfConfiguration.paymentActionNames();
    const main = this.flows.find(f => f.id == '0');
    return main ? main.actions.filter(a => names.includes(a.name)) : [];
  }

  /**
   * The data block a payment action is bound to (from its data_block_id parameter).
   * @param {stic_AwfAction} action
   * @returns {?stic_AwfDataBlock}
   */
  _paymentActionBlock(action) {
    const param = (action.parameters || []).find(p => p.name === 'data_block_id');
    const blockId = param ? param.value : null;
    return blockId ? (this.data_blocks.find(b => b.id === blockId) || null) : null;
  }

  /**
   * Whether the block or any of its group ancestors is repeatable (config variant).
   */
  isInsideRepeatableHierarchy(block) {
    return block.isInsideRepeatableHierarchy(this.data_blocks);
  }

  /**
   * Whether any OTHER block with platform coverage is a descendant of
   * the given block (cross-locks the parent's repeatability, V11).
   */
  hasPaymentRoutingDescendant(block) {
    return this.data_blocks.some(b => b.id !== block.id && b.getPlatformCoverage().length > 0 && this._isDescendantOf(b, block));
  }

  _isDescendantOf(block, ancestor) {
    let current = block.getParentBlock(this.data_blocks);
    const seen = new Set([block.id]);
    while (current && !seen.has(current.id)) {
      seen.add(current.id);
      if (current.id === ancestor.id) return true;
      current = current.getParentBlock(this.data_blocks);
    }
    return false;
  }

  /**
   * RECONCILES the payment actions with the platform coverage of every
   * stic_Payment_Commitments block:
   *   - ONE concrete platform action per AVAILABLE method configured, bound to
   *     the block, with a single Equal_To condition on `payment_method` (the dispatch) and the
   *     requisite on the block's save action.
   *   - Actions whose platform/block is no longer covered are torn down deterministically:
   *     their _ok actions move to the end of flow '0' and their _err actions to the error
   *     flow (nothing configured is lost).
   *   - Payment actions always sit BEFORE any manual terminal of flow '0' (Option A: a
   *     terminal OK would end the flow before the payment action runs).
   * Offline methods need NO action: the SaveRecord action stores the Payment Commitment.
   *
   * @param {?string} processingMode 'sync' | 'async' | null (null skips the mode check)
   */
  reconcilePaymentActions(processingMode = null) {
    const main = this.flows.find(f => f.id == '0');
    if (!main) return;

    // 1. Desired coverage: one entry per (block, platform)
    const desired = [];
    this.data_blocks.forEach(block => {
      if (processingMode !== null && processingMode !== 'sync') return;
      if (this.isInsideRepeatableHierarchy(block)) return;
      block.getPlatformCoverage().forEach(entry => {
        entry.methods.forEach(({ value: method, text: methodText }) => {
          desired.push({ block: block, platform: entry.platform, method: method, methodText: methodText });
        });
      });
    });

    // 2. Ensure the save actions of the desired blocks exist (the payment actions bind to
    //    them); regenerate runs this reconcile again at its end and completes everything.
    if (desired.some(d => !d.block.save_action_id)) {
      this.regenerateAutomaticActions();
      return;
    }

    // 3. Remove orphaned payment actions (one per available METHOD)
    const keyOf = (blockId, method) => (blockId ?? '') + '|' + (method ?? '');
    const desiredKeys = new Set(desired.map(d => keyOf(d.block.id, d.method)));
    this.getPaymentActions().forEach(action => {
      const boundBlock = this._paymentActionBlock(action);
      const paymentField = boundBlock ? boundBlock.getPaymentMethodField() : null;
      const conditionKey = (boundBlock && paymentField) ? boundBlock.name + '.' + paymentField.name : null;
      const methodCondition = conditionKey ? (action.conditions || []).find(c => c.field_name === conditionKey) : null;
      const method = methodCondition ? (methodCondition.value ?? '') + '' : null;
      if (!desiredKeys.has(keyOf(boundBlock ? boundBlock.id : null, method))) {
        this.teardownPaymentRouter(action);
      }
    });

    // 4. Ensure ONE action per available METHOD (single Equal_To condition — multiple
    //    conditions per action are deferred to a future PR)
    desired.forEach(({ block, platform, method, methodText }) => {
      const conditionKey = block.name + '.' + block.getPaymentMethodField().name;
      let action = this.getPaymentActions().find(a => {
        return (a.conditions || []).some(c => c.field_name === conditionKey && (c.value ?? '') + '' === method);
      });
      if (!action) {
        const def = utils.getDefinedAction(platform.action);
        if (!def) return;
        action = this.addAction(def, {
          data_block_id: { value: block.id, valueText: block.text, selectedOption: '' },
          platform: { value: platform.key, valueText: platform.name, selectedOption: '' },
        }, '0', null);
        if (!action) return;
        action.text = utils.translate('LBL_PAYMENT_ROUTER_ACTION_TITLE') + ': ' + methodText;
      }

      // Re-point the requisite and refresh the dispatch condition + title
      action.requisite_actions = block.save_action_id ? [block.save_action_id] : [];
      action.conditions = [new stic_AwfCondition({
        field_name: conditionKey,
        operator: 'Equal_To',
        value: method,
      })];
      action.text = utils.translate('LBL_PAYMENT_ROUTER_ACTION_TITLE') + ': ' + methodText;
    });

    // 5. Payment actions before any manual terminal (Option A)
    this.enforcePaymentActionsOrdering();
  }

  /**
   * Deterministic teardown of a payment action whose platform/block is
   * no longer covered. Nothing configured is lost: the _ok actions move to the end of flow '0'
   * and the _err actions to the end of the error flow. The action (and its empty sub-flows) is
   * then removed.
   * @param {stic_AwfAction} action
   */
  teardownPaymentRouter(action) {
    const main = this.flows.find(f => f.id == '0');
    const errorFlow = this.flows.find(f => f.id == '-1');
    const okFlow = this.flows.find(f => f.id === action.flow_success_id);
    const errFlow = this.flows.find(f => f.id === action.flow_error_id);

    if (okFlow && main) {
      okFlow.actions.forEach(innerAction => main.actions.push(innerAction));
      okFlow.actions = [];
    }
    if (errFlow && errorFlow) {
      errFlow.actions.forEach(innerAction => errorFlow.actions.push(innerAction));
      errFlow.actions = [];
    }
    this.removeAction('0', action.id);
  }

  /**
   * Deterministic ordering guarantee: payment actions must sit BEFORE any manual terminal of
   * flow '0' (Option A: a manual terminal OK would end the flow before the payment action
   * runs). Runs after every reconcilePaymentActions().
   */
  enforcePaymentActionsOrdering() {
    const main = this.flows.find(f => f.id == '0');
    if (!main) return;
    const names = stic_AwfConfiguration.paymentActionNames();
    const paymentActions = main.actions.filter(a => names.includes(a.name));
    if (paymentActions.length === 0) return;
    const lastIdx = Math.max(...paymentActions.map(a => main.actions.indexOf(a)));
    const before = main.actions.filter(a => a.is_terminal && !names.includes(a.name) && main.actions.indexOf(a) < lastIdx);
    before.forEach(terminal => {
      main.actions = main.actions.filter(a => a.id !== terminal.id);
      main.actions.push(terminal);
    });
  }

  /**
   * Aggregated validation errors (blocking save gate, D1 / task 4.7):
   * payment whitelist per PC block with a payment_method field.
   * @returns {string[]}
   */
  getRoutingValidationErrors() {
    const errors = [];
    this.data_blocks.forEach(block => {
      block.getPaymentValidationErrors(this.data_blocks).forEach(e => errors.push(e));
    });
    return errors;
  }

  static cleanName(name){
    // Convert to lowercase and normalize accents
    name = name.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

    // Replace any non valid char
    let nameClean = name.replace(/[^a-z0-9-]/g, "_");

    // Remove repeated _ or at the end
    nameClean = nameClean.replace(/_+/g, "_").replace(/_$/g, "");

    // If first char is a number add a preffix
    if (nameClean.match(/^[0-9]/)) {
      nameClean = "_" + nameClean;
    }

    return nameClean;
  }

  /**
   * Gets a safe name for a DataBlock using PascalCase of the moduleName.
   * Ex: "stic_AWF_Forms" -> "SticAdvancedWebForms"
   * Ex: "Contacts" -> "Contacts"
   */
  static getSafeNameFromModule(moduleName) {
    if (!moduleName) 
      return "Module";

    return moduleName
      .split(/[^a-zA-Z0-9]/)                                     // Split by "_" or non alphanumeric chars
      .filter(part => part.length > 0)                           // Remove empty parts
      .map(part => part.charAt(0).toUpperCase() + part.slice(1)) // Capitalize every part
      .join('');                                                 // Join without separators
  }

  updateDataBlockText(dataBlock, newText) {
    const oldName = dataBlock.name;
    let text = newText;
    let baseText = text.trim();
    let index = 0;
    while(this.data_blocks.some((b) => b.id != dataBlock.id && (b.text === text))) {
      index++;
      text = `${baseText} ${index}`;
    }
    dataBlock.text = text;

    // Refresh group titles across the hierarchy
    this.data_blocks.forEach(b => {
      if (b.isGroupHead(this.data_blocks)) {
        b.refreshGroupTitle(this.data_blocks);
      }
    });
    this.refreshGroups();

    // Update references in Actions
    this.flows.forEach(flow => {
      flow.actions.forEach(action => {
        action.parameters.forEach(param => {
          // Update value_text to this dataBlock
          if (param.value == dataBlock.id) {
            param.value_text = text;
          }

          //Update references to fields ("OldBlockName.Field" -> "NewBlockName.Field")
          if (typeof param.value === 'string') {
            const prefixOld = `${oldName}.`;
            const prefixNew = `${dataBlock.name}.`;
            
            const prefixDetachedOld = `_detached.${oldName}.`;
            const prefixDetachedNew = `_detached.${dataBlock.name}.`;

            if (param.value.startsWith(prefixOld)) {
              param.value = param.value.replace(prefixOld, prefixNew);
            } else if (param.value.startsWith(prefixDetachedOld)) {
              param.value = param.value.replace(prefixDetachedOld, prefixDetachedNew);
            }
          }

        });
      });
    });
  }

  /**
   * Gets a new DataBlock for specified module
   * @param {string} moduleName Module
   * @param {boolean} force 
   * @param {string} text 
   * @returns {stic_AwfDataBlock}
   */
  addDataBlockModule(moduleName, force = false, text = "") {
    let module = utils.getModuleInformation(moduleName);
    if (text == "") text = module.textSingular;

    // Find DataBlock for module
    let dataBlock = null;
    if (!force) {
      dataBlock = this.data_blocks.find((d) => d.module == moduleName);
      if (dataBlock) {
        return dataBlock;
      }
    }

    // Create DataBlock for module

    // Set unique text
    let baseText = text;
    let index = 0;
    while(this.data_blocks.some((b) => b.text === text)) {
      index++;
      text = `${baseText} ${index}`;
    }

    // Set unique name with Module name
    let baseName = stic_AwfConfiguration.getSafeNameFromModule(moduleName);
    index = 0;
    let name = `${baseName}${index}`; // Ex: SticAdvancedWebForms0
    while(this.data_blocks.some((b) => b.name === name)) {
      index++;
      name = `${baseName}${index}`;
    }

    dataBlock = new stic_AwfDataBlock({
      name: name,
      text: text,
      module: moduleName,
    });

    // Document blocks: auto-configure with specific fields instead of the normal loop
    // TODO: This is a temporary solution. In the future, we should have a more generic way to identify special modules with field files
    if (moduleName === 'Documents') {
      dataBlock.is_document_block = true;

      // Clear duplicate detections (not applicable for documents)
      dataBlock.duplicate_detections = [];

      // Add document_name field (required, form)
      const docNameFieldDef = module.fields['document_name'];
      if (docNameFieldDef) {
        let newField = new stic_AwfField();
        newField.updateWithFieldInformation(docNameFieldDef, 'form');
        newField.required = true;
        this.addDataBlockField(dataBlock, newField);
      }

      // Add status_id field (fixed, default "Active")
      const statusFieldDef = module.fields['status_id'];
      if (statusFieldDef) {
        let newField = new stic_AwfField();
        newField.updateWithFieldInformation(statusFieldDef, 'fixed');
        newField.setValueOptions(utils.getFieldOptions(statusFieldDef));
        let newFieldValueOption = newField.value_options.find(v => v.value == "Active");
        newField.value = newFieldValueOption.value;
        newField.value_text = newFieldValueOption.text;
        this.addDataBlockField(dataBlock, newField);
      }

      // Add active_date field (fixed, default "today")
      const activeDateFieldDef = module.fields['active_date'];
      if (activeDateFieldDef) {
        let newField = new stic_AwfField();
        newField.updateWithFieldInformation(activeDateFieldDef, 'fixed');
        let newFieldValue = utils.getList("stic_awf_forms_date_relative_list").find(i => i.id=="today");
        newField.value = newFieldValue.id;
        newField.value_text = newFieldValue.text;
        this.addDataBlockField(dataBlock, newField);
      }

      // Add file field (unlinked, type_in_form: 'file', non-removable)
      let fileField = new stic_AwfField({
        name: 'file',
        text_original: utils.translate('LBL_FIELD_UPLOAD'),
        label: utils.translateForFieldLabel('LBL_FIELD_UPLOAD'),
        type: 'file',
        type_field: 'unlinked',
        type_in_form: 'file',
        subtype_in_form: 'file_upload',
        required: true,
        required_in_form: true,
      });

      // // Attach validators by default
      // fileField.validations.push(new stic_AwfFieldValidation({
      //   name: utils.newId('val_'),
      //   validator: 'MaxDocumentSizeValidatorAction',
      //   message: utils.translate('LBL_MAX_DOCUMENT_SIZE_VALIDATOR_ACTION_ERROR_MESSAGE_TEXT'),
      //   params: { max_size_mb: '10' },
      //   is_automatic: true,
      // }));
      // fileField.validations.push(new stic_AwfFieldValidation({
      //   name: utils.newId('val_'),
      //   validator: 'AllowedExtensionsValidatorAction',
      //   message: utils.translate('LBL_ALLOWED_EXTENSIONS_VALIDATOR_ACTION_ERROR_MESSAGE_TEXT'),
      //   params: { extensions: 'pdf,doc,docx,jpg,png' },
      //   is_automatic: true,
      // }));

      this.addDataBlockField(dataBlock, fileField);

      this.data_blocks.push(dataBlock);
      this.refreshGroups();
      return dataBlock;
    }

    // Set initial fields
    let hasRequiredRelate = false;
    for (const fieldDef of Object.values(module.fields)) {
      if (fieldDef.required && fieldDef.type === 'relate') {
        hasRequiredRelate = true;
      }
      if (fieldDef.required) {
        let newField = new stic_AwfField();
        let type_field = 'form';
        if (fieldDef.required && fieldDef.default != null && fieldDef.default != '') {
            type_field = 'fixed';
        }
        newField.updateWithFieldInformation(fieldDef, type_field);
        newField.setValueOptions(utils.getFieldOptions(fieldDef));

        newField.required = fieldDef.required;
        this.addDataBlockField(dataBlock, newField);

        // Add in Duplicate detection (only if merge_filter == 'selected')
        if (fieldDef.merge_filter == 'selected') {
          dataBlock.addDuplicateDetectionFromModuleField(fieldDef);
        }
      }
    }

    this.data_blocks.push(dataBlock);
    this.refreshGroups();
    return dataBlock;
  }

  /**
   * Gets a new DataBlock unlinked (without module)
   * @param {string} text 
   * @returns {stic_AwfDataBlock}
   */
  addUnlinkedDataBlock(text) {
    // Generate a secure unique name
    let baseName = "NoModuleBlock";
    let index = 0;
    let name = `${baseName}${index}`;

    while(this.data_blocks.some((b) => b.name === name)) {
      index++;
      name = `${baseName}${index}`;
    }

    // Create DataBlock
    let dataBlock = new stic_AwfDataBlock({
      name: name,
      text: text,
      module: "", // No module set
      editable_text: true,
      required: false
    });

    this.data_blocks.push(dataBlock);
    this.refreshGroups();

    return dataBlock;
  }

  /**
   * Adds a field to a DataBlock
   * @param {stic_AwfDataBlock} dataBlock 
   * @param {stic_AwfField} field 
   * @returns {stic_AwfField}
   */
  addDataBlockField(dataBlock, field) {
    return dataBlock.addField(field);
  }

  /**
   * Adds or Updates a validation to a field
   * @param {stic_AwfField} field 
   * @param {stic_AwfFieldValidation} validation 
   * @returns {stic_AwfFieldValidation}
   */
  addOrUpdateFieldValidation(field, validation) {
    return field.addOrUpdateValidation(validation);
  }

  syncLayoutWithDataBlocks() {
    this.layout.syncWithDataBlocks(this.data_blocks);
  }

  /**
   * Deletes a DataBlock, removing all field references to the DataBlock
   * @param {stic_AwfDataBlock} dataBlock 
   */
  deleteDataBlock(dataBlock) {
    // Remove fields that reference this DataBlock (prevents "Fixed field without assigned value" errors)
    this.data_blocks.forEach(d => {
      let fieldsToRemove = d.fields.filter(f => f.value_type == 'dataBlock' && f.value == dataBlock.id);
      fieldsToRemove.forEach(f => {
        let moduleInfo = d.getModuleInformation();
        let relName = moduleInfo?.fields[f.name]?.options || '';
        if (!relName) {
          let relEntry = d.relationships.find(r => r.related_datablock_id === f.value);
          relName = relEntry?.name || '';
        }
        if (f.required) {
          // Field is required: keep it but convert to fixed (block no longer exists)
          f.value = '';
          f.value_text = '';
          f.value_type = 'fixed';
        } else {
          d.deleteField(f.name);
        }
        if (relName) {
          let targetBlock = this.data_blocks.find(tb => tb.id === f.value);
          if (targetBlock) {
            targetBlock.removeRelationship(relName, d.id);
          }
        }
      });
    });

    // Remove relationships pointing to this DataBlock
    this.data_blocks.forEach(d => {
      d.relationships = d.relationships.filter(r => r.related_datablock_id !== dataBlock.id);
    });

    // Remove DataBlock
    this.data_blocks = this.data_blocks.filter(d => d.id != dataBlock.id);

    // Clear group_root for children of the deleted block
    this.data_blocks.forEach(d => {
      if (d.group_root === dataBlock.id) {
        d.group_root = '';
      }
    });

    // Refresh group titles and remove deleted-block layout elements.
    this.refreshGroups();

    // Reconcile the router with the new block set
    this.reconcilePaymentActions();
  }

  deleteDataBlockField(dataBlock, field) {
    dataBlock.deleteField(field.name);

    if (field.type == 'relate' && field.value_type == 'dataBlock') {
      let moduleInfo = dataBlock.getModuleInformation();
      let fieldInfo = moduleInfo?.fields?.[field.name];
      let relName = fieldInfo?.options || '';
      if (!relName && fieldInfo?.link_name && moduleInfo?.relationships) {
        let matchedRel = Object.values(moduleInfo.relationships).find(r => r.link_name === fieldInfo.link_name);
        relName = matchedRel?.name || '';
      }
      if (!relName) {
        let relEntry = dataBlock.relationships.find(r => r.related_datablock_id === field.value);
        relName = relEntry?.name || '';
      }
      const validRelNames = new Set([relName, fieldInfo?.link_name].filter(Boolean));
      const relInfo = relName ? moduleInfo?.relationships?.[relName] : null;
      if (relInfo?.link_name) validRelNames.add(relInfo.link_name);

      // Remove Relationship Action
      const relateAction = this.flows.flatMap(f => f.actions).find(a => {
        if (a.name == 'RelateRecordsAction') {
          return a.parameters.find(p => p.name == 'data_block_id' && (p.value == dataBlock.id || p.value == field.value)) &&
                 a.parameters.find(p => p.name == 'target_object' && p.selectedOption != 'value' && (p.value == field.value || p.value == dataBlock.id)) &&
                 (a.parameters.find(p => p.name == 'field_to_update' && p.value == `${dataBlock.name}.${field.name}`) ||
                  a.parameters.find(p => p.name == 'relationship_name' && validRelNames.has(p.value)));
        }
        return false;
      });
      if (relateAction) {
        this.flows.forEach(flow => {
          flow.actions = flow.actions.filter(a => a.id != relateAction.id);
        });
      }

      // Remove the relationship from this block (N side)
      if (relName) {
        dataBlock.removeRelationship(relName, field.value);
        let targetBlock = this.data_blocks.find(d => d.id == field.value);
        if (targetBlock) {
          targetBlock.removeRelationship(relName, dataBlock.id);
        }
      }
    }

    // Invalidate paramter actions depending on this field
    let fieldRef = `${dataBlock.name}.${field.name}`;
    if (field.type_field === 'unlinked') { 
      fieldRef = `_detached.${fieldRef}`;
    }
    this.flows.forEach(flow => {
      flow.actions.forEach(action => {
        action.parameters.forEach(param => {
          if (param.value === fieldRef) {
            param.value = "";
            param.value_text = "";
          }
        });
      });
    });
    this.refreshGroups();

    // Reconcile the router (e.g. removing payment_method turns routing off)
    this.reconcilePaymentActions();
  }

  /**
   * Returns a flat list of all fields in the form to be used in selectors (conditions, parameters, etc.)
   * @param {string} excludeField (Optional) The field name to exclude from the list (to avoid circular references)
   * @returns {Array} [{name: 'Block.Field', text: 'BlockName » Field label'}]
   */
  getAllFieldsInForm(excludeName = null, includeRepeatable = false) {
    let allFields = [];

    this.data_blocks.forEach(block => {
      // Exclude fields from repeatable blocks from global conditions
      if (!includeRepeatable && (block.is_repeatable || (block.group_root && block.group_root !== ''))) {
        return;
      }
      block.fields.forEach(field => {
        if (field.type_field === 'fixed') return;
        let fullName = block.getFieldInputName(field);
        if (excludeName && fullName === excludeName) return;

        // Get display text: "Block Text » Field Label"
        let label = field.label || field.text_original;
        let displayText = `${block.text} » ${utils.fromFieldLabelText(label)}`;

        allFields.push({
          name: fullName,
          text: displayText
        });
      });
    });

    return allFields;
  }

  /**
   * Gets the field definition by its full HTML name
   * @param {string} fullName The full HTML name of the field (BlockName.FieldName)
   * @returns {stic_AwfField|null} The field definition or null if not found
   */
  getFieldDefinitionByHtmlName(fullName) {
    if (!fullName) return null;

    for (const block of this.data_blocks) {
      for (const field of block.fields) {
        if (block.getFieldInputName(field) === fullName) {
          return field;
        }
      }
    }
    return null;
  }

  /**
   * 
   * @param {string} datablockId 
   * @param {string} relationshipName 
   * @param {string} relatedDatablockId 
   * @param {string} newDataBlockText 
   * @returns 
   */
  addDataBlockRelationship(datablockId, relationshipName, relatedDatablockId, newDataBlockText) {

    // Find Relationship
    let rel = this.getAllDataBlockRelationships()[datablockId].find(r => r.name == relationshipName);
    if (!rel) return null;

    // Find Datablock
    let dataBlock = this.data_blocks.find(d => d.id == datablockId);
    if (!dataBlock) return null;

    // Find related Datablock
    let relDatablock = null;
    if (relatedDatablockId != -1) {
      relDatablock = this.data_blocks.find(d => d.id == relatedDatablockId);
    } else {
      relDatablock = this.addDataBlockModule(rel.module, true, newDataBlockText);
    }
    if (!relDatablock) return null;

    let relationshipType = utils.getModuleInformation(dataBlock.module).relationships[relationshipName]?.relationship_type || 'many-to-many';
    let moduleInfo = utils.getModuleInformation(dataBlock.module);
    let targetModuleInfo = utils.getModuleInformation(relDatablock.module);
    let hasRelateField = moduleInfo && Object.values(moduleInfo.fields).some(f => f.type === 'relate' && f.options === relationshipName);
    let targetHasRelateField = targetModuleInfo && Object.values(targetModuleInfo.fields).some(f => f.type === 'relate' && f.options === relationshipName);
    // Fallback: check relationship metadata for virtual 1-N relationships
    if (!hasRelateField && !targetHasRelateField) {
      let relData = (moduleInfo?.relationships?.[relationshipName]) || (targetModuleInfo?.relationships?.[relationshipName]);
      if (relData?.type === '1-N' || relData?.relationship_type === 'one-to-many') {
        if (relData.module_orig === dataBlock.module) hasRelateField = true;
        if (relData.module_orig === relDatablock.module) targetHasRelateField = true;
      }
    }
    let bothHaveRelate = hasRelateField && targetHasRelateField;

    // If the initiating block has the relate field and already has an initiator relationship
    // with this name, block it (a block can only be the N side once per relationship).
    // Entries with role 'target' are inverse (1 side) and don't block.
    if (hasRelateField && dataBlock.relationships.some(r => r.name === relationshipName && r.role !== 'target')) return dataBlock;

    // Determine the actual N-side (the block that has the relate field with FK).
    // initiator_id must point to the N-side regardless of which block initiated the UI action,
    // otherwise direction logic (requisites, arrows) fails.
    let nSideId;
    if (hasRelateField) {
      nSideId = dataBlock.id;
    } else if (targetHasRelateField) {
      nSideId = relDatablock.id;
    } else {
      nSideId = dataBlock.id;
    }

    // Store relationship on both blocks, tagging each with the initiator's id so downstream
    // direction logic (arrows, labels) can tell N side from 1 side.
    // When origin and destination are the same block, only store once to avoid duplicates.
    dataBlock.relationships.push({
      name: relationshipName,
      related_datablock_id: relDatablock.id,
      initiator_id: nSideId,
    });
    if (dataBlock.id !== relDatablock.id) {
      if (bothHaveRelate) {
        relDatablock.relationships.push({
          name: relationshipName,
          related_datablock_id: dataBlock.id,
          role: 'target',
          initiator_id: nSideId,
        });
      } else {
        relDatablock.relationships.push({
          name: relationshipName,
          related_datablock_id: dataBlock.id,
          initiator_id: nSideId,
        });
      }
    }

    // For 1-N relationships with relate fields: add server field on the block that owns
    // the relate field (the "N" side), pointing to the other block (the "1" side).
    // For self-referencing (both have relate), only the initiating block gets the server field.
    [{block: dataBlock, target: relDatablock}, {block: relDatablock, target: dataBlock}].forEach(({block, target}) => {
      if (bothHaveRelate && block.id !== datablockId) return;
      let blockModuleInfo = utils.getModuleInformation(block.module);
      if (!blockModuleInfo) return;
      let relateFields = Object.values(blockModuleInfo.fields).filter(
        f => f.type === 'relate' && f.options === relationshipName
      );
      relateFields.forEach(fieldInfo => {
        let fieldIndex = block.fields.findIndex(f => f.name === fieldInfo.name);
        let existingField;
        if (fieldIndex >= 0) {
          existingField = block.fields[fieldIndex];
        } else {
          existingField = block.addFieldFromModuleField(fieldInfo);
          fieldIndex = block.fields.findIndex(f => f.name === fieldInfo.name);
        }
        existingField.type_field = 'fixed';
        existingField.in_form = false;
        existingField.value_type = 'dataBlock';
        existingField.value = target.id;
        existingField.value_text = target.text;
        if (fieldIndex >= 0) {
          block.fields.splice(fieldIndex, 1, existingField);
        }
      });
    });

    this.refreshGroups();
    return dataBlock;
  }

  /**
   * Deletes a relationship between two DataBlocks, removing any auto-created relate field
   * and the associated RelateRecordsAction.
   * @param {string} datablockId One of the DataBlock ids in the relationship
   * @param {string} relName The relationship name
   * @param {string} relatedDatablockId The other DataBlock id in the relationship
   */
  deleteRelationship(datablockId, relName, relatedDatablockId) {
    let dataBlock = this.data_blocks.find(d => d.id == datablockId);
    if (!dataBlock) return;
    let relDatablock = this.data_blocks.find(d => d.id == relatedDatablockId);

    // Collect both canonical relationship name and link field names on either block
    const validRelNames = new Set([relName]);
    const origRelInfo = dataBlock.getModuleInformation()?.relationships?.[relName];
    if (origRelInfo?.link_name) validRelNames.add(origRelInfo.link_name);
    const destRelInfo = relDatablock?.getModuleInformation()?.relationships?.[relName];
    if (destRelInfo?.link_name) validRelNames.add(destRelInfo.link_name);

    // Find the auto-created relate field (if any) on either block
    let relateField = null;
    let relateFieldBlock = null;
    [dataBlock, relDatablock].forEach(block => {
      if (!block || relateField) return;
      let moduleInfo = block.getModuleInformation();
      let blockRelLinkName = moduleInfo?.relationships?.[relName]?.link_name;
      let relateFieldNames = Object.values(moduleInfo?.fields || {}).filter(
        f => f.type === 'relate' && (f.options === relName || (blockRelLinkName && f.link_name === blockRelLinkName))
      ).map(f => f.name);
      relateField = block.fields.find(f =>
        relateFieldNames.includes(f.name) && f.value_type == 'dataBlock' &&
        (f.value == datablockId || f.value == relatedDatablockId)
      );
      if (relateField) relateFieldBlock = block;
    });

    if (relateField && relateField.type === 'relate' && relateField.value_type === 'dataBlock') {
      // Drop the auto-created relate field (required or not): keeping it as a
      // fixed field with no value makes the block invalid.
      this.deleteDataBlockField(relateFieldBlock, relateField);
    } else {
      // No auto-created relate field (N-M): remove relationship + action.
      if (relateField) {
        relateField.value = '';
        relateField.value_text = '';
        relateField.value_type = 'fixed';
      }
      dataBlock.removeRelationship(relName, relatedDatablockId);
      if (relDatablock) {
        relDatablock.removeRelationship(relName, datablockId);
      }
      this.refreshGroups();

      // Remove RelateRecordsAction for this relationship
      this.flows.forEach(flow => {
        flow.actions = flow.actions.filter(a => {
          if (a.name == 'RelateRecordsAction') {
            let p1 = a.parameters.find(p => p.name == 'data_block_id' && (p.value == datablockId || p.value == relatedDatablockId));
            let pTarget = a.parameters.find(p => p.name == 'target_object' && p.selectedOption != 'value' && (p.value == datablockId || p.value == relatedDatablockId));
            let p2 = a.parameters.find(p => p.name == 'relationship_name' && validRelNames.has(p.value));
            return !(p1 && pTarget && p2);
          }
          return true;
        });
      });
    }
  }

  /**
   * Get all defined Relationships in all modules represented in data_blocks array
   * @returns {object} map with all DataBlock relationships, indexed by DataBlock id
   * DataBlockRelationship: { name, text, module_orig, field_orig, relationship, module_dest, datablock, module, textExtended, datablock_orig, datablock_dest }
   */
  getAllDataBlockRelationships() {
    let allRelationships = {};

    this.data_blocks.forEach(d => {
      if (!d.module) return;
      let moduleInfo = utils.getModuleInformation(d.module);
      // The module is not enabled/known (e.g. a related module hidden from the
      // tabs, like internal helper modules): there is no relationship
      // information for it, so the block contributes no relationships
      if (!moduleInfo) return;
      allRelationships[d.id] = [];

      // Base list: ALL module relationships (used + unused), deduplicated by name
      let seenNames = new Set();
      Object.values(moduleInfo.relationships).forEach(r => {
        if (seenNames.has(r.name)) return;
        seenNames.add(r.name);
        let rel = {...r};
        rel.datablock = d.id;
        rel.module = rel.module_orig == d.module ? rel.module_dest : rel.module_orig;
        rel.textExtended = `${rel.text} (${STIC.enabledModules?.[rel.module]?.text || rel.module})`;
        rel.datablock_orig = "";
        rel.datablock_dest = "";
        allRelationships[d.id].push(rel);
      });

      // Sort alphabetically
      allRelationships[d.id].sort((a, b) => a.textExtended.localeCompare(b.textExtended));

      // Mark used relationships from block.relationships[]
      d.relationships.forEach(dbrel => {
        let rel = allRelationships[d.id].find(r => r.name === dbrel.name && !r.datablock_orig);
        if (rel) {
          // First usage: mark the base entry
          rel.datablock_orig = d.id;
          rel.datablock_dest = dbrel.related_datablock_id;
          if (dbrel.initiator_id) rel.initiator_id = dbrel.initiator_id;
        } else {
          // Subsequent usage (N-M reuse): clone a fresh entry
          let baseRel = allRelationships[d.id].find(r => r.name === dbrel.name);
          if (!baseRel) return;
          let newRel = {
            ...baseRel,
            datablock_orig: d.id,
            datablock_dest: dbrel.related_datablock_id,
          };
          if (dbrel.initiator_id) newRel.initiator_id = dbrel.initiator_id;
          allRelationships[d.id].push(newRel);
        }
      });
    });

    return allRelationships;
  }

  /**
   * Gets the module related with relationship in current DataBlock
   * @param {string} datablockId 
   * @param {string} relationshipName 
   * @returns {string} The module name
   */
  getRelationshipModule(datablockId, relationshipName) {
    if (!relationshipName) return undefined;
    return this.getAllDataBlockRelationships()[datablockId]?.find(r => r.name==relationshipName || r.link_name == relationshipName)?.module;
  }

  /**
   * Get all available DataBlocks that can be related with current DataBlock in the relationship
   * @param {string} datablockId 
   * @param {string} relationshipName 
   * @returns {array}
   * AvailableDataBlock: { id, text }
   */
  getAvailableDataBlocksForRelationship(datablockId, relationshipName) {
    let module = this.getRelationshipModule(datablockId, relationshipName);
    if (!module) return [];

    // Exclude blocks already related via this relationship
    let block = this.data_blocks.find(d => d.id == datablockId);
    let alreadyRelatedIds = new Set();
    if (block) {
      block.relationships
        .filter(r => r.name === relationshipName)
        .forEach(r => alreadyRelatedIds.add(r.related_datablock_id));
    }

    let dataBlocks = [];
    this.data_blocks
      .filter(d => d.module == module && !alreadyRelatedIds.has(d.id))
      .forEach(db => {
        dataBlocks.push({id: db.id, text: db.text});
      });
    dataBlocks.push({ id: -1, text: utils.translate('LBL_DATABLOCK_NEW') });

    return dataBlocks;
  }

  /**
   * Cleans group metadata ONLY if the block is no longer a group at all.
   * A block is a group if: it is repeatable OR optional OR has children.
   * @param {stic_AwfDataBlock} block
   */
  cleanGroupMetadataIfNeeded(block) {
    if (!block) return;
    const children = block.getChildren(this.data_blocks);
    const isStillGroup = block.is_repeatable || block.is_optional || children.length > 0;

    if (!isStillGroup) {
      block.group_title = '';
    }
  }

  /**
   * Helper to check if a candidate block depends on parentBlock via relate field or relationship.
   * Thin wrapper around stic_AwfDataBlock::isRelationalChild (unified dependency check).
   * @param {stic_AwfDataBlock} candidate 
   * @param {stic_AwfDataBlock} parentBlock 
   * @returns {boolean}
   */
    isBlockDependentOnParent(candidate, parentBlock) {
      if (!candidate || !parentBlock) return false;
      return candidate.isRelationalChild(parentBlock.id, this.data_blocks);
    }

  /**
   * Optional heads nest freely; repeatable heads must remain valid at the joining point.
   * @param {stic_AwfDataBlock} head
   * @param {stic_AwfDataBlock} parentBlock
   * @returns {boolean}
   */
  canAdoptHeadIntoGroup(head, joinUnder) {
    return globalThis.stic_AwfGroupPolicy.canAdoptHead(head, joinUnder, this.data_blocks);
  }

  /**
   * Adopts dependent orphans transitively when a block becomes a group head.
   * @param {stic_AwfDataBlock} parentBlock 
   */
   adoptRelatedOrphans(parentBlock) {
    if (!parentBlock) return;

    const parentGroupRoot = (parentBlock.group_root && parentBlock.group_root !== parentBlock.id) ? parentBlock.group_root : null;

    // Determine the root ID of this group hierarchy
    const thisGroupRootId = parentGroupRoot || parentBlock.id;

    const queue = [parentBlock];
    const visited = new Set([parentBlock.id]);
    
    while (queue.length > 0) {
      const current = queue.shift();
      
      this.data_blocks.forEach(candidate => {
        if (visited.has(candidate.id)) return;

        // Respect exclusions for the top root and the current joining head.
        if (candidate.isExcludedFromGroup(thisGroupRootId)
            || candidate.isExcludedFromGroup(parentBlock.id)
            || candidate.isExcludedFromGroup(current.id)) {
          return;
        }

        // Consider orphans, same-group siblings and existing direct members.
        const isOrphan = candidate.is_root;
        const isSameGroupChild = parentGroupRoot && candidate.group_root === parentGroupRoot
          && candidate.id !== parentBlock.id;
        const isCurrentChild = candidate.id !== current.id && candidate.group_root === current.id;
        if (!isOrphan && !isSameGroupChild && !isCurrentChild) return;

        // Existing members are already part of the hierarchy: expand through
        // them WITHOUT touching their group_root (re-parenting a correctly
        // nested member would flatten the group)
        if (isCurrentChild) {
          visited.add(candidate.id);
          queue.push(candidate);
          return;
        }

        // Validate repeatable heads at their actual joining point.
        if ((candidate.is_repeatable || candidate.is_optional)
          && !this.canAdoptHeadIntoGroup(candidate, current)) return;

        if (this.isBlockDependentOnParent(candidate, current)) {
          if (current.hasAncestor(candidate, this.data_blocks)) return; // Cycle guard

          // The candidate depends on `current` (the member the BFS expanded
          // through), so it nests under IT: at the first level current IS the
          // head (same as the old parentBlock.id), at deeper levels it nests
          // under the member (per-instance FK direction)
          candidate.group_root = current.id;
          // The candidate joins THIS group: clear only THIS group's exclusion,
          // keeping the exclusions of other groups (e.g. a central block shared
          // by two optional groups stays excluded from the other one)
          candidate.removeGroupExclusion(parentBlock.id);
          candidate.removeGroupExclusion(thisGroupRootId);

          visited.add(candidate.id);
          queue.push(candidate);
        }
      });
    }

    parentBlock.refreshGroupTitle(this.data_blocks);

    if (parentGroupRoot) {
      const parentGroup = this.data_blocks.find(b => b.id === parentGroupRoot);
      if (parentGroup) parentGroup.refreshGroupTitle(this.data_blocks);
    }
  }

  /**
   * Releases direct children to the parent's level and resets group metadata.
   * @param {stic_AwfDataBlock} parentBlock
   */
  disbandGroup(parentBlock) {
    if (!parentBlock) return;

    // Move only direct children so nested group subtrees stay intact.
    const releaseTo = (parentBlock.group_root && parentBlock.group_root !== parentBlock.id) ? parentBlock.group_root : '';
    const descendants = parentBlock.getDescendants(this.data_blocks);

    descendants.forEach(child => {
      // Clear exclusions related to the disbanded group.
      child.removeGroupExclusion(parentBlock.id);
      child.removeGroupExclusion(releaseTo);
      child.clearLegacyGroupExcluded();
    });
    parentBlock.getChildren(this.data_blocks).forEach(child => {
      child.group_root = releaseTo;
    });

    // Reset limits and clear group metadata
    parentBlock.min_instances = 1;
    parentBlock.max_instances = 1;
    parentBlock.group_title = '';
    parentBlock.is_custom_group_title = false;
    parentBlock.clearGroupExclusions();
  }

  /**
   * Toggles repeatable status without destroying optionality (0..N <-> 0..1).
   * @param {stic_AwfDataBlock} block 
   * @param {boolean} isRepeatable 
   */
  setBlockRepeatable(block, isRepeatable) {
    if (!block) return;

    if (isRepeatable) {
      if (!block.canBeRepeatable(this.data_blocks)) return;
      block.max_instances = null; // Unlimited (>1)

      // Clean exclusion: this block is now an independent group head
      block.clearGroupExclusions();

      // Auto-adopt orphan dependent blocks
      this.adoptRelatedOrphans(block);
      block.refreshGroupTitle(this.data_blocks);

      // Ensure default group title if missing
      if (!block.group_title || !block.group_title.trim()) {
        block.group_title = globalThis.stic_AwfGroupPolicy.groupTitle(block, this.data_blocks);
      }

      if (!block.element_singular_name) {
        block.element_singular_name = block.text;
      }
    } else {
      block.max_instances = 1;

      // If it is also NOT optional, completely disband the group
      if (!block.is_optional) {
        this.ungroupBlock(block);
        return;
      }
    }

    block.sanitizeRepeatableLimits();
    this.cleanGroupMetadataIfNeeded(block);
    this.prepareForSave();
    this.syncLayoutWithDataBlocks();
  }

  /**
   * Toggles optional status without destroying repeatability (0..N <-> 1..N).
   * @param {stic_AwfDataBlock} block 
   * @param {boolean} isOptional 
   */
  setBlockOptional(block, isOptional) {
    if (!block) return;

    if (isOptional) {
      if (block.getOptionalDisabledReason(this.data_blocks) != null) return;
      block.min_instances = 0;

      // Clean exclusion: this block is now an independent group head
      block.clearGroupExclusions();

      // Auto-adopt orphan dependent blocks
      this.adoptRelatedOrphans(block);
      block.refreshGroupTitle(this.data_blocks);

      // Ensure default group labels if missing
      if (!block.group_title || !block.group_title.trim()) {
        block.group_title = globalThis.stic_AwfGroupPolicy.groupTitle(block, this.data_blocks);
      }
    } else {
      block.min_instances = 1;

      // If it is also NOT repeatable, completely disband the group
      if (!block.is_repeatable) {
        this.ungroupBlock(block);
        return;
      }
    }


    block.sanitizeRepeatableLimits();
    this.cleanGroupMetadataIfNeeded(block);
    this.prepareForSave();
    this.syncLayoutWithDataBlocks();
  }
  
  /**
   * Hard reset: completely disbands a group into a standard 1..1 standalone block.
   * @param {stic_AwfDataBlock} block 
   */
  ungroupBlock(block) {
    if (!block) return;
    this.disbandGroup(block);
    this.prepareForSave();
    this.syncLayoutWithDataBlocks();
  }

  /**
   * Manually assign a child block to a parent group.
   * @param {string} parentBlockId 
   * @param {string} childBlockId 
   */
  addChildToGroup(parentBlockId, childBlockId) {
    const parent = this.data_blocks.find(b => b.id === parentBlockId);
    const child = this.data_blocks.find(b => b.id === childBlockId);

    if (!parent || !child) return;
    if (!globalThis.stic_AwfGroupPolicy.canJoin(parent, child, this.data_blocks)) return;

    const parentGroupRoot = (parent.group_root && parent.group_root !== parent.id) ? parent.group_root : null;

    // The child explicitly (re-)joins THIS group: clear only THIS group's
    // exclusion, keeping the exclusions the user made against OTHER groups
    // (e.g. a central block shared by two optional groups)
    child.removeGroupExclusion(parent.id);
    child.removeGroupExclusion(parentGroupRoot);
    child.clearLegacyGroupExcluded();
    child.group_root = parent.id;

    // Re-adopt relational descendants and clear THEIR exclusion for this group
    const descendants = child.getRelationalDescendants(this.data_blocks);
    descendants.forEach(d => {
      d.removeGroupExclusion(parent.id);
      d.removeGroupExclusion(parentGroupRoot);
      d.clearLegacyGroupExcluded();

      if ((d.is_root || (parentGroupRoot && d.group_root === parentGroupRoot))
          && !d.is_repeatable && !d.is_optional && !d.isGroupHead(this.data_blocks)) {
        d.group_root = parent.id;
      }
    });

    this.refreshGroups();
  }

  /**
   * Removes a child block from its current group along with its relational descendants.
   * @param {string} childBlockId 
   */
  removeChildFromGroup(childBlockId) {
    const child = this.data_blocks.find(b => b.id === childBlockId);
    if (!child) return;
    if (!child.canLeaveGroup(this.data_blocks)) return;

    // The group root they are being unlinked from
    const currentGroupRootId = child.group_root;

    // Add this group to the child's exclusions without clearing other groups.
    child.addGroupExclusion(currentGroupRootId);
    child.group_root = '';

    // Prevent the former parent from being adopted back under the child.
    const oldRoot = this.data_blocks.find(b => b.id === currentGroupRootId);
    if (oldRoot) oldRoot.addGroupExclusion(child.id);

    // Descendants in the same group leave with the child and are excluded from that root
    const relationalDescendants = child.getRelationalDescendants(this.data_blocks);
    relationalDescendants.forEach(descendant => {
      if (descendant.group_root === currentGroupRootId || descendant.group_root === child.id) {
        descendant.addGroupExclusion(currentGroupRootId);
        descendant.group_root = '';
      }
    });

    this.refreshGroups();
  }

  /**
   * Returns action-group metadata for repeatable roots and grouped blocks.
   * @param {stic_AwfDataBlock} block
   * @returns {object|null} { rootBlockId, groupTitle, isRoot } or null
   */
  getRepeatGroupInfo(block) {
    if (!block) return null;
    let rootBlock = null;
    let isRoot = false;
    if (block.is_repeatable) {
      rootBlock = block;
      isRoot = true;
    } else if (block.group_root && block.group_root !== '') {
      rootBlock = this.data_blocks.find(b => b.id === block.group_root) || null;
    }
    if (!rootBlock) return null;
    return {
      rootBlockId: rootBlock.id,
      groupTitle: rootBlock.group_title || rootBlock.text,
      isRoot: isRoot,
    };
  }

  /**
   * Resolves the block referenced by a parameter value, including the selected
   * DATA_BLOCK/FIELD option of an OPTION_SELECTOR.
   * @param {stic_AwfActionParameter} param
   * @param {object|null} actionDefinition
   * @returns {stic_AwfDataBlock|null}
   */
  _getBlocksForActionParameter(param, actionDefinition = null) {
    if (!param || !param.value) return [];
    let paramType = param.type;
    if (paramType === 'optionSelector') {
      const paramDef = (actionDefinition?.parameters || []).find(p => p.name === param.name);
      const selectedOption = (paramDef?.selectorOptions || []).find(o => o.name === param.selectedOption);
      if (!selectedOption) return [];
      paramType = selectedOption.resolvedType;
    }

    // Direct data-block reference
    if (paramType === 'dataBlock') {
      const block = this.data_blocks.find(b => b.id === param.value);
      return block ? [block] : [];
    }
    // Field-based reference: value is "<prefix>BlockName.field"
    if (paramType === 'field' || paramType === 'field_list' || paramType === 'crmRecord') {
      const fieldKeys = paramType === 'field_list' ? String(param.value).split(',') : [String(param.value)];
      const blocks = [];
      fieldKeys.forEach((fieldKey) => {
        const raw = fieldKey.trim();
        const stripped = raw.startsWith('_detached.') ? raw.slice('_detached.'.length) : raw;
        const dotPos = stripped.indexOf('.');
        if (dotPos <= 0) return;
        const blockName = stripped.slice(0, dotPos);
        const block = this.data_blocks.find(b => b.name === blockName);
        if (block && !blocks.some(existing => existing.id === block.id)) blocks.push(block);
      });
      return blocks;
    }
    return [];
  }

  /**
   * Returns the repeatable group used for Step 3 action badges.
   * @param {stic_AwfDataBlock} block
   * @returns {stic_AwfDataBlock|null}
   */
  getBlockMotorGroup(block) {
    if (!block) return null;
    // Optional-only groups are not shown as repeatable action badges.
    if (block.is_repeatable) return block;
    const head = block.getGroupHeadBlock(this.data_blocks);
    return (head && head.is_repeatable) ? head : null;
  }

  /**
   * Returns the group head of a block for DISPLAY purposes: the nearest ancestor (or self)
   * that acts as a group head — repeatable, optional, OR a simple block with children.
   * Unlike getBlockMotorGroup, this includes optional and simple groups (not just repeatable).
   * @param {stic_AwfDataBlock} block
   * @returns {stic_AwfDataBlock|null}
   */
  _getBlockGroupHead(block) {
    if (!block) return null;
    if (block.is_repeatable || block.is_optional || block.getChildren(this.data_blocks).length > 0) return block;
    let current = block.getParentBlock(this.data_blocks);
    while (current) {
      if (current.is_repeatable || current.is_optional || current.getChildren(this.data_blocks).length > 0) return current;
      current = current.getParentBlock(this.data_blocks);
    }
    return null;
  }

  /**
   * Returns the group binding of an action for DISPLAY purposes (badge, grouping).
   * Inspects ALL parameters (dataBlock, field, field_list, crmRecord types) and execution
   * conditions — not just `data_block_id` — so custom actions with non-standard parameter
   * names are correctly detected. Detects any group type (repeatable, optional, or simple
   * with children). Always computed LIVE from the current data-block structure.
   * @param {stic_AwfAction} action
   * @returns {object|null} { rootBlockId, groupTitle, isRoot } or null
   */
  getActionGroupBinding(action) {
    if (!action) return null;
    const blocksReferenced = new Set();
    const actionDefinition = utils.getDefinedActions()?.find(d => d.name === action.name);

    // 1. All parameters — resolve blocks via _getBlocksForActionParameter (handles dataBlock,
    //    field, field_list, crmRecord types, not just data_block_id)
    (action.parameters || []).forEach(param => {
      this._getBlocksForActionParameter(param, actionDefinition)
        .forEach(block => blocksReferenced.add(block.id));
    });

    // 2. Conditions — field_name is "BlockName.field"
    (action.conditions || []).forEach(cond => {
      if (!cond.field_name) return;
      const raw = String(cond.field_name);
      const stripped = raw.startsWith('_detached.') ? raw.slice('_detached.'.length) : raw;
      const dotPos = stripped.indexOf('.');
      if (dotPos <= 0) return;
      const blockName = stripped.slice(0, dotPos);
      const block = this.data_blocks.find(b => b.name === blockName);
      if (block) blocksReferenced.add(block.id);
    });

    // Find the first referenced block whose group head exists.
    for (const blockId of blocksReferenced) {
      const block = this.data_blocks.find(b => b.id === blockId);
      if (!block) continue;
      const head = this._getBlockGroupHead(block);
      if (head) {
        return {
          rootBlockId: head.id,
          groupTitle: head.group_title || head.text,
          isRoot: head.id === block.id,
        };
      }
    }
    return null;
  }

  /**
   * Returns the repeatable motor group used by Step 3 action badges.
   * Terminal/global actions have no motor group.
   * @param {stic_AwfAction} action
   * @returns {object|null} { rootBlockId, groupTitle, isRoot } or null if the action is scalar-only
   */
  getActionMotorGroup(action) {
    if (!action) return null;
    // Terminal/global actions have no motor group.
    if (action.is_terminal) return null;
    const def = utils.getDefinedActions()?.find(d => d.name === action.name);
    if (def && def.resumptionContext === 'original_user' && !def.isTerminal) {
      // Pure global actions (e.g. one-off admin notice) — no motor group.
      // Heuristic: treat deferred "original_user" non-terminal actions as global.
      // (Terminal flag is authoritative; this is a secondary guard.)
    }

    const blocksReferenced = new Set();
    // 1. Parameters
    (action.parameters || []).forEach(param => {
      this._getBlocksForActionParameter(param, def)
        .forEach(block => blocksReferenced.add(block.id));
    });
    // 2. Conditions — field_name is "BlockName.field"
    (action.conditions || []).forEach(cond => {
      if (!cond.field_name) return;
      const raw = String(cond.field_name);
      const stripped = raw.startsWith('_detached.') ? raw.slice('_detached.'.length) : raw;
      const dotPos = stripped.indexOf('.');
      if (dotPos <= 0) return;
      const blockName = stripped.slice(0, dotPos);
      const block = this.data_blocks.find(b => b.name === blockName);
      if (block) blocksReferenced.add(block.id);
    });

    // Find the first referenced block whose motor group is repeatable.
    // All repeatable-bound references must share the SAME motor group (disjoint rule, §2.3);
    // if two different motor groups are found, the action is in an inconsistent state —
    // return the first so the UI can highlight the conflict.
    let motorFound = null;
    for (const blockId of blocksReferenced) {
      const block = this.data_blocks.find(b => b.id === blockId);
      if (!block) continue;
      const motor = this.getBlockMotorGroup(block);
      if (motor) {
        if (!motorFound) {
          motorFound = motor;
        } else if (motor.id !== motorFound.id) {
          // Cross-group conflict — keep the first detected motor; the UI layer
          // (getAllowedParamBlocks) will prevent adding the conflicting reference.
          break;
        }
      }
    }
    if (!motorFound) return null;
    return {
      rootBlockId: motorFound.id,
      groupTitle: motorFound.group_title || motorFound.text,
      isRoot: true,
    };
  }

  /**
   * Re-evaluate and update all groups on the form: orphan adoption and group titles.
   */
  refreshGroups() {
    // Process EVERY group head (root groups AND subgroup heads).
    this.data_blocks.forEach(block => {
      if (block.is_repeatable || block.is_optional || block.getChildren(this.data_blocks).length > 0) {
        this.adoptRelatedOrphans(block);
        block.refreshGroupTitle(this.data_blocks);
      }
    });
    this.prepareForSave();
    this.syncLayoutWithDataBlocks();
  }

  /**
   * Builds the recursive Step 2 tree and cuts malformed cycles.
   * @returns {Array<{block: stic_AwfDataBlock, isGroup: boolean, members: Array}>}
   */
  getVisualTree() {
    const buildNode = (block, seen) => {
      if (seen.has(block.id)) return null; // cycle edge: block is already rendered
      const isGroup = block.isGroupHead(this.data_blocks);
      const next = new Set(seen); next.add(block.id);
      const members = isGroup
        ? block.getChildren(this.data_blocks).map(c => buildNode(c, next)).filter(Boolean)
        : [];
      return { block, isGroup, members };
    };
    return this.getOrderedDataBlocks().filter(b => b.is_root).map(b => buildNode(b, new Set())).filter(Boolean);
  }

  getOrderedDataBlocks() {
    const ordered = [];
    const visited = new Set();

    /**
     * Gets the direct GROUP MEMBERS of a parent block.
     * Only group membership (group_root) nests a block under its parent in the
     * Step 2 tree: a block that is merely relationally dependent (relate field
     * or relationship, with no group) is rendered as a standalone top-level
     * card, so it must NOT be pulled next to its parent — repositioning
     * ungrouped blocks made them change order "without apparent reason" and
     * also kept them in the wrong place after leaving a group.
     */
    const getGroupMembers = (parent) => {
      return this.data_blocks.filter(candidate => candidate.id !== parent.id && candidate.group_root === parent.id);
    };

    /**
     * DFS Traversal helper. `chain` guards against malformed group_root
     * cycles (a corrupted config would otherwise recurse forever).
     */
    const traverse = (block, chain = new Set()) => {
      if (!block || visited.has(block.id)) return;

      // GUARANTEE: If block belongs to a group root that hasn't been visited yet,
      // force traversal of the group root FIRST.
      if (block.group_root && block.group_root !== block.id && !visited.has(block.group_root)) {
        const rootBlock = this.data_blocks.find(b => b.id === block.group_root);
        if (rootBlock && !chain.has(rootBlock.id)) {
          chain.add(block.id);
          traverse(rootBlock, chain);
          return; // The root traversal will recursively visit this child in correct order
        }
      }

      visited.add(block.id);
      ordered.push(block);

      // Get the group members of this block
      const members = getGroupMembers(block);

      // Sort members Top-Down (parents before their children)
      members.sort((a, b) => {
        if (a.isRelationalChild(b.id, this.data_blocks)) return 1;  // 'b' is parent of 'a' -> 'b' comes first
        if (b.isRelationalChild(a.id, this.data_blocks)) return -1; // 'a' is parent of 'b' -> 'a' comes first
        return this.data_blocks.indexOf(a) - this.data_blocks.indexOf(b);
      });

      // Recurse into members
      members.forEach(child => traverse(child, chain));
    };

    // Single pass in creation order: top-level blocks keep the order in which
    // they were created (same order as before a group/relationship exists),
    // and each group's members are visited right after their root. The old
    // version walked top-level roots FIRST and appended the rest at the end,
    // which silently reordered blocks that only had a relationship.
    this.data_blocks.forEach(block => traverse(block));

    return ordered;
  }

  /**
   * Regenerates automatic actions (Save and Relate) based on current Data Blocks.
   * It should be called before entering action configuration (Step 3).
   */
  regenerateAutomaticActions() {
    const mainFlow = this.flows.find(f => f.id == '0');
    if (!mainFlow) return;

    // Capture the saved relative order of the actions (the order the user chose).
    // It is passed to the topological sort so the regenerated flow keeps this
    // order wherever the dependencies allow it (stable sort).
    // Regenerated save/document actions keep their IDs (recoverable by ID);
    // RelateRecordsAction are recreated with a new ID (recoverable by parameter
    // signature).
    const savedIndexById = new Map();
    const actionSignature = (a) => (a.parameters || []).map(p => `${p.name}=${p.value}#${p.selectedOption ?? ''}`).join('|');
    const savedIndexBySignature = new Map();
    mainFlow.actions.forEach((action, index) => {
      savedIndexById.set(String(action.id), index);
      if (!savedIndexBySignature.has(actionSignature(action))) {
        savedIndexBySignature.set(actionSignature(action), index);
      }
    });

    // Clean: Remove automatic SaveRecord, RelateRecords, and SaveDocumentBlock actions
    // (they will be regenerated below). Other automatic actions (e.g., CheckSessionAction)
    // are managed separately and must be preserved.
    const regeneratedActionNames = ['SaveRecordAction', 'RelateRecordsAction', 'SaveDocumentBlockAction'];

    mainFlow.actions = mainFlow.actions.filter(a => 
      !a.is_automatic || !regeneratedActionNames.includes(a.name)
    );
    
    // Preserve old save_action_ids so manual actions' requisite_actions stay valid
    const oldSaveActionIds = {};
    this.data_blocks.forEach(b => {
        if (b.save_action_id) oldSaveActionIds[b.id] = b.save_action_id;
    });

    // Reset saved action IDs on blocks before regenerating
    this.data_blocks.forEach(b => b.save_action_id = "");

    // Define the standard order for automatic actions
    // Using -1 ensures they will be inserted before default manual actions (0)
    const AUTO_ACTION_ORDER = -1;

    // Relationships handled by SaveRecordAction (FK pre-injected before save).
    // These are skipped when generating RelateRecordsAction later.
    const handledRelationshipNames = new Set();

    // Detect FK injection cycles during action generation.
    // For each cycle in the FK dependency graph (block A informs B, B informs C,
    // C informs A), break ONE edge so that the broken relationship is handled by
    // RelateRecordsAction (post-save FK injection) instead of SaveRecordAction
    // (pre-save FK injection). This avoids "FK to a not-yet-saved block" errors.
    const deferredFkEdges = new Set();

    // 1. Collect all candidate FK edges (initiator block -> target block)
    const allDataBlockRels = this.getAllDataBlockRelationships();
    const fkEdgeCandidates = [];
    this.data_blocks.forEach(block => {
      if (!block.module || block.is_document_block) return;
      const blockRels = allDataBlockRels[block.id] || [];
      const activeRels = blockRels.filter(r => r.datablock_orig && r.datablock_dest);
      const moduleInfo = utils.getModuleInformation(block.module);
      activeRels.forEach(r => {
        if (r.datablock_orig !== block.id) return;
        if (!r.name) return;
        if (r.initiator_id && r.initiator_id !== block.id) return;
        if (r.datablock_orig === r.datablock_dest) return;
        const relateField = moduleInfo && Object.values(moduleInfo.fields).find(
          f => f.type === 'relate' && f.options === r.name
        );
        if (relateField && relateField.id_name) {
          fkEdgeCandidates.push({
            initiatorBlockId: block.id,
            targetBlockId: r.datablock_dest,
            relName: r.name,
            key: `${block.id}|${r.datablock_dest}|${r.name}`
          });
        }
      });
    });

    // 2. Iteratively defer ONE edge of each detected cycle until the FK dependency graph is acyclic.
    // Terminates: each iteration defers exactly one edge from the finite candidate set;
    // once every edge is deferred the graph has no edges left and cannot be cyclic.
    while (true) {
      // Dependency graph: edge target -> initiator 
      const adjacency = new Map();
      this.data_blocks.forEach(b => adjacency.set(b.id, []));
      fkEdgeCandidates.forEach(edge => {
        if (deferredFkEdges.has(edge.key)) return;
        if (!adjacency.has(edge.initiatorBlockId)) return;
        const neighbors = adjacency.get(edge.targetBlockId);
        if (neighbors) neighbors.push(edge.initiatorBlockId);
      });

      const cyclicComponent = this._getStronglyConnectedComponents(adjacency)
        .find(component => component.length > 1);
      if (!cyclicComponent) break; // No more cycles: the graph is acyclic

      const componentSet = new Set(cyclicComponent);
      // Defer the first candidate edge whose endpoints belong to the cyclic component
      const cycleEdge = fkEdgeCandidates.find(edge =>
        !deferredFkEdges.has(edge.key) &&
        componentSet.has(edge.initiatorBlockId) &&
        componentSet.has(edge.targetBlockId)
      );
      if (!cycleEdge) break; // Defensive: unreachable while a cyclic component exists

      // Break this single edge
      deferredFkEdges.add(cycleEdge.key);
    }

    // Generate SAVE actions for each DataBlock.
    // Uses SaveRecordAction when the block has outgoing 1-N relationships,
    // so that FK values are injected before the first save.
    // Document blocks use SaveDocumentBlockAction instead.
    this.data_blocks.forEach(block => {
      if (!block.module) return;

      // Document blocks: generate SaveDocumentBlockAction
      if (block.is_document_block) {
        const originalDef = utils.getDefinedActions().find(a => a.name == 'SaveDocumentBlockAction');
        if (originalDef) {
          const actionDef = { ...originalDef, isAutomatic: true, order: AUTO_ACTION_ORDER };
          const params = {
            'data_block_id': { value: block.id, valueText: block.text, selectedOption: '' }
          };
          const newAction = this.addAction(actionDef, params, '0');
          if (newAction) {
            block.save_action_id = newAction.id;
            newAction.text = `${utils.translate('LBL_SAVE_DOCUMENT_BLOCK_ACTION_TITLE')}: ${block.text}`;
          }
        }
        return; // Skip the rest of the save action generation
      }

      const allRels = this.getAllDataBlockRelationships();
      const blockRels = allRels[block.id] || [];
      const activeRels = blockRels.filter(r => r.datablock_orig && r.datablock_dest);
      const moduleInfo = utils.getModuleInformation(block.module);

      // Find outgoing 1-N relationships by the presence of a relate field with id_name,
      // which represents the FK column. Relate fields carry the resolved relationship name
      // in their 'options' property (populated by getModuleInformation() in Utils.php).
      const outgoing1n = activeRels.filter(r => {
        if (r.datablock_orig !== block.id) return false;
        if (!r.name) return false;
        // Only the initiator (N-side) should inject FKs
        if (r.initiator_id && r.initiator_id !== block.id) return false;
        // Self-referencing: cannot inject FK before save (target not yet saved)
        if (r.datablock_orig === r.datablock_dest) return false;
        // Skip cycle-breaking (deferred) edges: handled as RelateRecordsAction instead of FK injection.
        if (deferredFkEdges.has(`${block.id}|${r.datablock_dest}|${r.name}`)) return false;
        const relateField = moduleInfo && Object.values(moduleInfo.fields).find(
          f => f.type === 'relate' && f.options === r.name
        );
        return relateField && relateField.id_name;
      }).map(r => {
        const relateField = Object.values(moduleInfo.fields).find(
          f => f.type === 'relate' && f.options === r.name
        );
        return { ...r, id_name: relateField.id_name };
      });

      const originalDef = utils.getDefinedAction('SaveRecordAction');
      if (originalDef) {
        const actionDef = { ...originalDef, isAutomatic: true, order: AUTO_ACTION_ORDER };

        // Base parameters
        const params = {
          'data_block_id': { value: block.id, valueText: block.text, selectedOption: '' }
        };
        // Inject relationship configurations ONLY if they exist
        if (outgoing1n.length > 0) {
          params['relation_configs'] = {
            value: JSON.stringify(outgoing1n.map(r => ({
              id_name: r.id_name,
              target_block_id: r.datablock_dest,
              relationship_name: r.name
            }))),
            valueText: outgoing1n.map(r => {
              const targetBlock = this.data_blocks.find(b => b.id === r.datablock_dest);
              const relText = r.text || r.name;
              return `${relText} (${r.name}): ${targetBlock ? targetBlock.text : r.datablock_dest}`;
            }).join('\n'),
            selectedOption: ''
          };
        }
        const newAction = this.addAction(actionDef, params, '0', oldSaveActionIds[block.id]);
        if (newAction) {
          block.save_action_id = newAction.id;
          newAction.text = `${utils.translate('LBL_SAVE_RECORD_ACTION_TITLE')}: ${block.text}`;
          newAction.repeat_group = this.getRepeatGroupInfo(block);
          outgoing1n.forEach(r => handledRelationshipNames.add(r.name));
        }
      }
    });

    // Add requisites ensuring the 1-side is saved before the N-side (FK injection target).
    // Only the N-side (initiator) adds a requisite on the 1-side (target).
    this.data_blocks.forEach(block => {
      // Add requisites for FK-injected relationships (1-N): the N-side (initiator)
      // must execute after the 1-side (target) save.
      if (block.save_action_id) {
        const allRels = this.getAllDataBlockRelationships();
        (allRels[block.id] || [])
          .filter(r => r.datablock_orig && r.datablock_dest && handledRelationshipNames.has(r.name) && r.initiator_id === block.id && 
                       !deferredFkEdges.has(`${block.id}|${r.datablock_dest}|${r.name}`))
          .forEach(r => {
            const targetBlock = this.data_blocks.find(b => b.id === r.datablock_dest);
            if (targetBlock && targetBlock.save_action_id && targetBlock.save_action_id !== block.save_action_id) {
              const saveAction = mainFlow.actions.find(a => a.id === block.save_action_id);
              if (saveAction && !saveAction.requisite_actions.includes(targetBlock.save_action_id)) {
                saveAction.requisite_actions.push(targetBlock.save_action_id);
              }
            }
          });
      }

      // Generate RelateRecordsActions for relate fields with fixed values.
      const moduleInfo = block.getModuleInformation();
      if (moduleInfo) {
        block.fields.forEach(field => {
          if (field.type === 'relate' && field.value_type === 'fixed' && field.value) {
            let relationshipName = '';
            const moduleFieldInfo = moduleInfo.fields[field.name];
            if (moduleFieldInfo && moduleFieldInfo.type === 'relate') {
              relationshipName = moduleFieldInfo.options || moduleFieldInfo.link_name || '';
            }
            if (relationshipName) {
              const originalDef = utils.getDefinedAction('RelateRecordsAction');
              if (originalDef) {
                const actionDef = {
                  ...originalDef,
                  isAutomatic: true,
                  order: AUTO_ACTION_ORDER
                };
                const params = {
                  'data_block_id': { value: block.id, valueText: block.text, selectedOption: '' },
                  'target_object': { value: field.value, valueText: field.value_text || field.value, selectedOption: 'value' },
                  'relationship_name': { value: relationshipName, valueText: relationshipName, selectedOption: '' }
                };
                if (moduleFieldInfo.options && moduleFieldInfo.id_name) {
                  params['relation_id_name'] = { value: moduleFieldInfo.id_name, valueText: moduleFieldInfo.id_name, selectedOption: '' };
                }
                const newAction = this.addAction(actionDef, params, '0');
                if (newAction) {
                  newAction.text = `${utils.translate('LBL_RELATE_RECORDS_ACTION_TITLE')}: ${block.text}.${field.text_original || field.name} = ${field.value_text || field.value}`;
                  newAction.repeat_group = this.getRepeatGroupInfo(block);
                }
              }
            }
          }
        });
      }
    });

    // Generate RELATE actions for Block-to-Block relationships.
    // Skip those already handled by SaveRecordAction.
    const allRels = this.getAllDataBlockRelationships();
    Object.keys(allRels).forEach(blockId => {
      const blockRels = allRels[blockId];
      const activeRels = blockRels.filter(r => r.datablock_orig && r.datablock_dest);
      
      // Skip relationships already handled by SaveRecordAction (FK pre-injection).
      // Both directions are skipped since the initiator's FK injection is sufficient.
      // IMPORTANT: match the usage, not just the relationship name. The same relationship
      // name can be FK-handled for a different pair of blocks (A informs B) while a
      // self-referencing usage (B informs B) still needs its own RelateRecordsAction,
      // because self-references are never FK-injected (the target is not saved yet).
      // See SinergiaTIC/SinergiaCRM#1345.
      activeRels.forEach(rel => {
        if (rel.datablock_orig === blockId) {
          // Skip only if handled by SaveRecordAction, is not a self-reference AND not deferred (cycle-breaking): deferred edges must be handled by RelateRecordsAction.
          if (handledRelationshipNames.has(rel.name) && rel.datablock_orig !== rel.datablock_dest && !deferredFkEdges.has(`${blockId}|${rel.datablock_dest}|${rel.name}`)) return;
          // Skip non-initiator: N-M is bidirectional (one action suffices),
          // 1-N fallback FK injection is done on the initiator side.
          if (rel.initiator_id && rel.initiator_id !== blockId) return;
          
          const originalDef = utils.getDefinedAction('RelateRecordsAction');
          if (originalDef) {
            const blockOrig = this.data_blocks.find(b => b.id == rel.datablock_orig);
            const blockDest = this.data_blocks.find(b => b.id == rel.datablock_dest);
            
            if (blockOrig && blockDest) {
              const actionDef = { 
                ...originalDef, 
                isAutomatic: true, 
                order: AUTO_ACTION_ORDER 
              };
              
              const params = {
                'data_block_id': { value: blockOrig.id, valueText: blockOrig.text, selectedOption: '' },
                'target_object': { value: blockDest.id, valueText: blockDest.text, selectedOption: 'datablock' },
                'relationship_name': { value: rel.link_name || rel.name, valueText: rel.text, selectedOption: '' }
              };
              
              // Determine if this is 1-N (has a relate field) or N-M (no relate field)
              const moduleOrigInfo = utils.getModuleInformation(blockOrig.module);
              let isOneToMany = false;
              if (moduleOrigInfo) {
                const relateField = Object.values(moduleOrigInfo.fields).find(
                  f => f.type === 'relate' && f.options === rel.name
                );
                if (relateField && relateField.id_name) {
                  isOneToMany = true;
                  if (!rel.initiator_id || rel.initiator_id === blockOrig.id) {
                    params['relation_id_name'] = { value: relateField.id_name, valueText: relateField.id_name, selectedOption: '' };
                  }
                }
              }
              
              const arrow = isOneToMany ? '\u27f6' : '\u27f7';
              const newAction = this.addAction(actionDef, params, '0');
              if (newAction) {
                newAction.text = `${utils.translate('LBL_RELATE_RECORDS_ACTION_TITLE')}: ${blockOrig.text} ${arrow} ${blockDest.text}`;
                // A block-to-block relationship belongs to a group if either side is part of one.
                // The group of the initiator side (blockOrig) takes precedence; otherwise fall back to dest.
                newAction.repeat_group = this.getRepeatGroupInfo(blockOrig) || this.getRepeatGroupInfo(blockDest);
              }
            }
          }
        }
      });
    });

    // Sort actions topologically based on requisite_actions dependencies,
    // keeping (restoring) the saved relative order of the actions wherever
    // the dependencies allow it.
    const priority = new Map(); // actionId -> saved index (or Infinity when unknown)
    mainFlow.actions.forEach((action) => {
      let index = savedIndexById.get(String(action.id));
      if (index === undefined) {
        index = savedIndexBySignature.get(actionSignature(action));
      }
      priority.set(String(action.id), index === undefined ? Infinity : index);
    });
    this.sortFlowTopologically(mainFlow, priority);
    this.groupAutomaticActionsByRepeatBranch(mainFlow);

    // Reconcile the payment router with the derived routing state
    this.reconcilePaymentActions();
  }

  /**
   * Sorts the actions of a flow topologically using Kahn's algorithm based on requisite_actions.
   * The sort is STABLE with respect to the saved relative order: when two actions have no
   * pending dependency between them, the priority of each action (its saved array index,
   * provided by the caller) — or its current array index by default — decides which one is
   * sorted first. This keeps the order chosen by the user wherever the dependencies
   * (requisite_actions) allow it.
   * While unsorted actions remain, it locates ONE requirement cycle (a strongly connected
   * component) and breaks ONE of its edges (removes it from requisites) before resuming the
   * sort, preserving every other ordering constraint. The deferred (broken) edges are
   * returned for informational purposes; the current callers do not consume them.
   * @param {stic_AwfFlow} flow The flow to sort
   * @param {Map<string, number>} priority Saved action positions
   * @returns {Array} Deferred cycle edges
   */
  sortFlowTopologically(flow, priority = null) {
    if (!flow || !flow.actions || flow.actions.length === 0) return [];

    const actionMap = new Map();
    flow.actions.forEach(action => actionMap.set(action.id, action));

    const inDegree = new Map();
    const dependents = new Map();
    flow.actions.forEach(action => {
      inDegree.set(action.id, 0);
      dependents.set(action.id, []);
    });
    flow.actions.forEach(action => {
      (action.requisite_actions || []).forEach(reqId => {
        if (actionMap.has(reqId)) {
          dependents.get(reqId).push(action.id);
          inDegree.set(action.id, inDegree.get(action.id) + 1);
        }
      });
    });

    // Kahn's algorithm (BFS) with STABLE candidate selection: among the actions
    // ready to be executed, the one with the lowest saved index goes first, so
    // the user-defined relative order survives whenever the dependencies allow it.
    // Sort keys: (saved priority, current array index, discovery order). The last
    // one makes the result deterministic on any ECMAScript engine.
    let sorted = [];
    let sortedSet = new Set();
    let queue = []; // Entries: { id, value, fallback, seq }
    let seq = 0;
    let currentIndexOf = new Map();
    flow.actions.forEach((a, index) => currentIndexOf.set(a.id, index));
    const priorityValueOf = (id) =>
      priority && priority.has(String(id)) ? priority.get(String(id)) : Infinity;
    const enqueue = (id) => queue.push({
      id: id,
      value: priorityValueOf(id),
      fallback: currentIndexOf.get(id) ?? Number.MAX_SAFE_INTEGER,
      seq: seq++,
    });
    const dequeue = () => {
      queue.sort((a, b) => (a.value - b.value) || (a.fallback - b.fallback) || (a.seq - b.seq));
      return queue.shift().id;
    };

    inDegree.forEach((deg, id) => { if (deg === 0) enqueue(id); });

    const runQueue = () => {
      while (queue.length > 0) {
        const currentId = dequeue();
        sorted.push(currentId);
        sortedSet.add(currentId);
        dependents.get(currentId).forEach(depId => {
          inDegree.set(depId, inDegree.get(depId) - 1);
          if (inDegree.get(depId) === 0) enqueue(depId);
        });
      }
    };
    runQueue();

    // Cycle handling: while unsorted actions remain, break ONE edge of ONE
    // requirement cycle per iteration and resume the sort. Cycle edges are found
    // inside strongly connected components, so actions merely blocked downstream
    // of a cycle never get their requisites broken.
    let deferred = [];
    while (sorted.length < flow.actions.length) {
      const cycleEdge = this._findCycleEdgeInRemaining(actionMap, sortedSet);
      if (!cycleEdge) break; // No breakable cycle edge found (unexpected): stop breaking

      deferred.push({ from: cycleEdge.from, to: cycleEdge.to });

      // Remove the deferred edge so the sort can proceed. It is dropped from both
      // sides (requisites and dependents) so the BFS propagation cannot account
      // for it twice.
      const action = actionMap.get(cycleEdge.to);
      action.requisite_actions = action.requisite_actions.filter(r => r !== cycleEdge.from);
      dependents.set(cycleEdge.from, dependents.get(cycleEdge.from).filter(depId => depId !== cycleEdge.to));
      inDegree.set(cycleEdge.to, inDegree.get(cycleEdge.to) - 1);
      if (inDegree.get(cycleEdge.to) === 0) enqueue(cycleEdge.to);
      runQueue();
    }

    // If there are still unsorted actions (no cycle edge could be broken),
    // force them at the end preserving their original order (resilience).
    flow.actions.forEach(a => {
      if (!sortedSet.has(a.id)) {
        sorted.push(a.id);
        sortedSet.add(a.id);
      }
    });

    // Reorder flow.actions according to topological order
    let sortedMap = new Map();
    sorted.forEach((id, index) => sortedMap.set(id, index));
    flow.actions.sort((a, b) => (sortedMap.get(a.id) ?? 0) - (sortedMap.get(b.id) ?? 0));

    // Keep pre-auto → auto → manual → terminal categories contiguous.
    const preAutoActions = flow.actions.filter(action => !action.is_automatic && !action.is_terminal && action.order < -1);
    const autoActions = flow.actions.filter(action => action.is_automatic);
    const manualActions = flow.actions.filter(action => !action.is_automatic && !action.is_terminal && action.order >= -1);
    const terminalActions = flow.actions.filter(action => action.is_terminal);
    flow.actions = [...preAutoActions, ...autoActions, ...manualActions, ...terminalActions];

    flow.actions.forEach(action => {
      if (action.is_automatic) action.order = -1;
      else if (action.is_terminal) { /* keep 999 */ }
      else if (action.order < -1) { /* keep pre-auto negative order */ }
      else action.order = 0;
    });

    return deferred;
  }

  /**
   * Finds an edge that belongs to a requirement cycle among the not-yet-sorted
   * actions. Uses strongly connected components so that only edges INSIDE a cycle
   * are returned: actions merely blocked downstream of a cycle are never chosen,
   * so their requisites are always preserved.
   * @param {Map} actionMap Map of actionId -> action
   * @param {Set} sortedSet Set of actionIds already sorted
   * @returns {Object|null} { from, to } edge inside a cycle, or null if none
   */
  _findCycleEdgeInRemaining(actionMap, sortedSet) {
    // Build the dependency graph of the remaining actions
    // (edge: dependent -> requisite; the direction is irrelevant for SCCs)
    const adjacency = new Map();
    actionMap.forEach((action, actionId) => {
      if (sortedSet.has(actionId)) return;
      adjacency.set(actionId, []);
      (action.requisite_actions || []).forEach(reqId => {
        if (!sortedSet.has(reqId) && actionMap.has(reqId)) {
          adjacency.get(actionId).push(reqId);
        }
      });
    });

    // Any edge inside a strongly connected component closes (part of) a cycle.
    // Single-node components only yield an edge for self-requisites (degenerate
    // one-node cycles).
    const components = this._getStronglyConnectedComponents(adjacency);
    for (const component of components) {
      const componentSet = new Set(component);
      for (const actionId of component) {
        const action = actionMap.get(actionId);
        const cycleReq = (action.requisite_actions || []).find(reqId => componentSet.has(reqId));
        if (cycleReq) return { from: cycleReq, to: actionId };
      }
    }
    return null;
  }

  /**
   * Computes the strongly connected components (SCCs) of a directed graph using
   * an iterative Tarjan's algorithm. Nodes in the same SCC can reach each other,
   * so a component with more than one node always contains at least one cycle,
   * while edges that merely leave a component can never close one. Used to decide
   * which dependency can safely be deferred when breaking cycles.
   * @param {Map} adjacency Map of nodeId -> Array of reachable nodeIds (directed edges)
   * @returns {Array} Array of components, each an Array of nodeIds
   */
  _getStronglyConnectedComponents(adjacency) {
    const indexMap = new Map(); // Discovery index of each node
    const lowLink = new Map();  // Smallest discovery index reachable from each node
    const onStack = new Set();
    const nodeStack = [];
    let nextIndex = 0;
    const components = [];

    const visit = (rootId) => {
      // Explicit DFS stack of [nodeId, neighborCursor] to avoid deep recursion
      const frames = [[rootId, 0]];
      indexMap.set(rootId, nextIndex);
      lowLink.set(rootId, nextIndex);
      nextIndex++;
      nodeStack.push(rootId);
      onStack.add(rootId);

      while (frames.length > 0) {
        const frame = frames[frames.length - 1];
        const nodeId = frame[0];
        const neighbors = adjacency.get(nodeId) || [];

        if (frame[1] < neighbors.length) {
          const neighborId = neighbors[frame[1]++];
          if (!indexMap.has(neighborId)) {
            // Tree edge: descend
            indexMap.set(neighborId, nextIndex);
            lowLink.set(neighborId, nextIndex);
            nextIndex++;
            nodeStack.push(neighborId);
            onStack.add(neighborId);
            frames.push([neighborId, 0]);
          } else if (onStack.has(neighborId)) {
            // Neighbor is on the stack: update the low link
            lowLink.set(nodeId, Math.min(lowLink.get(nodeId), indexMap.get(neighborId)));
          }
        } else {
          // Node finished: propagate the low link to its parent, then check
          // whether it is the root of a strongly connected component
          frames.pop();
          if (frames.length > 0) {
            const parentId = frames[frames.length - 1][0];
            lowLink.set(parentId, Math.min(lowLink.get(parentId), lowLink.get(nodeId)));
          }
          if (lowLink.get(nodeId) === indexMap.get(nodeId)) {
            // SCC root: pop the component members off the stack
            const component = [];
            let memberId;
            do {
              memberId = nodeStack.pop();
              onStack.delete(memberId);
              component.push(memberId);
            } while (memberId !== nodeId);
            components.push(component);
          }
        }
      }
    };

    adjacency.forEach((_, nodeId) => {
      if (!indexMap.has(nodeId)) visit(nodeId);
    });

    return components;
  }

  /**
   * Groups automatic actions from the same repeatable-data-block branch
   * contiguously, without violating their topological dependencies.
   */
  groupAutomaticActionsByRepeatBranch(flow) {
    if (!flow || !Array.isArray(flow.actions) || flow.actions.length < 2) return;

    const automaticActions = flow.actions.filter(action => action.is_automatic);
    if (automaticActions.length < 2) return;

    const topoPosition = new Map(flow.actions.map((action, index) => [action.id, index]));
    const branchKey = action => {
      const motor = this.getActionMotorGroup(action);
      return motor ? motor.rootBlockId : '';
    };
    const branchOrder = new Map();
    automaticActions.forEach(action => {
      const key = branchKey(action);
      if (!branchOrder.has(key)) branchOrder.set(key, topoPosition.get(action.id));
    });
    const clustered = [...automaticActions].sort((a, b) => {
      const keyA = branchKey(a), keyB = branchKey(b);
      if (keyA === keyB) return topoPosition.get(a.id) - topoPosition.get(b.id);
      if (keyA === '') return -1; // Scalar automatic actions stay first.
      if (keyB === '') return 1;
      const orderDifference = branchOrder.get(keyA) - branchOrder.get(keyB);
      return orderDifference || (keyA < keyB ? -1 : 1);
    });

    const autoPosition = new Map(clustered.map((action, index) => [action.id, index]));
    let branchOrderValid = true;
    for (const action of clustered) {
      for (const reqId of (action.requisite_actions || [])) {
        if (autoPosition.has(reqId) && autoPosition.get(reqId) > autoPosition.get(action.id)) {
          branchOrderValid = false;
          break;
        }
      }
      if (!branchOrderValid) break;
    }
    if (!branchOrderValid) {
      clustered.sort((a, b) => topoPosition.get(a.id) - topoPosition.get(b.id));
    }

    let nextAutomatic = 0;
    flow.actions = flow.actions.map(action =>
      action.is_automatic ? clustered[nextAutomatic++] : action
    );
  }

  /**
   * Add new action to flow
   *
   * @param {object} actionDef The Action definition (from ActionDefinitionDTO)
   * @param {object} params A map of parameters, ex: { 'param_name': { value: 'value', selectedOption: 'opt' } }
   * @param {string} flowId Id of the flow where action will be added (ex: '0' for main flow)
   * @returns {stic_AwfAction} The new action
   */
  addAction(actionDef, params = {}, flowId = '0', existingId = null) {
    const flow = this.flows.find(f => f.id == flowId);
    if (!flow) {
      console.error(`Flow with ID ${flowId} not found.`);
      return null;
    }

    // If it is a terminal action, we assign order to 999
    const defaultOrder = actionDef.isTerminal ? 999 : (actionDef.order ?? 0);

    const newAction = new stic_AwfAction({
      ...(existingId ? { id: existingId } : {}),
      name: actionDef.name,
      title: actionDef.title, 
      text: actionDef.title,
      description: actionDef.description,
      category: actionDef.category,
      is_user_selectable: actionDef.isUserSelectable,
      is_automatic: actionDef.isAutomatic,
      is_terminal: actionDef.isTerminal,
      continue_on_error: actionDef.defaultContinueOnError || false,
      order: defaultOrder,
      flow_success_text: actionDef.flowSuccessLabel || utils.translate("LBL_FLOW_DEFERRED_MAIN"),
      flow_error_text: actionDef.flowErrorLabel || utils.translate("LBL_FLOW_ONERROR"),
    });

    const requisiteActions = new Set(); 
    (actionDef.parameters || []).forEach(paramDef => {      
      const paramConfig = params[paramDef.name];       
      const paramValue = paramConfig?.value ?? paramDef.defaultValue;
      const newParam = new stic_AwfActionParameter({
        name: paramDef.name,
        text: paramDef.text,
        type: paramDef.type,
        required: paramDef.required,
        value: paramValue,
        value_text: paramConfig?.valueText ?? paramValue,
        selectedOption: paramConfig?.selectedOption ?? '',
      });

      newAction.parameters.push(newParam);

      // Requisites: If param is Datablock or resolvedType is DataBlock
      const paramIsDataBlock = (paramDef.type === 'dataBlock') || 
                               (paramDef.selectorOptions || []).find(o => o.name == newParam.selectedOption)?.resolvedType === 'dataBlock';

      if (paramIsDataBlock && newParam.value) {
        const requiredBlock = this.data_blocks.find(b => b.id == newParam.value);

        if (requiredBlock && requiredBlock.save_action_id) {
          requisiteActions.add(requiredBlock.save_action_id);
        }
      }
    });

    // Assign requisites
    newAction.requisite_actions = Array.from(requisiteActions);

    // Add Action to flow
    this.upsertAction(newAction, actionDef.type, flow, null);

    return newAction;
  }

  /**
   * Central logic for manipulating actions and flows: Insert or Update an action to a Flow
   * @param {stic_AwfAction} action The Action 
   * @param {string} actionType The Action definition type (from ActionDefinitionDTO)
   * @param {stic_AwfFlow} flow the flow where action will be added or updated
   * @param {string} originalId Id of the action (null if is a new action)
   */
  upsertAction(action, actionType, flow, originalId = null) {
    // Deferred Actions management
    if (actionType === 'Deferred') {
      const okFlowId = `${action.id}_ok`;
      const errorFlowId = `${action.id}_err`;
      action.flow_success_id = okFlowId;
      action.flow_error_id = errorFlowId;

      // We create sub-flows if they don't exist
      let okFlow = this.flows.find(f => f.id === okFlowId);
      if (!okFlow) {
        okFlow = new stic_AwfFlow({ id: okFlowId, name: `${action.name}_Ok` });
        this.flows.push(okFlow);

        // Look for action definition and move terminal actions if new aresumptionContext is original user browser
        const def = utils.getDefinedActions().find(d => d.name === action.name);
        if (action.is_terminal && def && def.resumptionContext === 'original_user') {
          // Move every other terminal action of the flow into the new ok sub-flow
          // (several conditioned terminal actions are allowed: issue #1627)
          let terminalIndex;
          while ((terminalIndex = flow.actions.findIndex(a => a.order === 999 && a.id !== (originalId || action.id))) !== -1) {
            const terminalAction = flow.actions.splice(terminalIndex, 1)[0];
            okFlow.actions.push(terminalAction);
          }
        }
      }

      let errFlow = this.flows.find(f => f.id === errorFlowId);
      if (!errFlow) {
        errFlow = new stic_AwfFlow({ id: errorFlowId, name: `${action.name}_Error` });
        this.flows.push(errFlow);
      }

      okFlow.label = action.text + ": " + action.flow_success_text;
      errFlow.label = action.text + ": " + action.flow_error_text;
    }

    // Insert or update to the flow
    if (!originalId) {
      // New action: Order-based insertion
      let insertIndex = flow.actions.length;
      for (let i = 0; i < flow.actions.length; i++) {
        if ((flow.actions[i].order ?? 0) > (action.order ?? 0)) {
          insertIndex = i;
          break;
        }
      }
      flow.actions.splice(insertIndex, 0, action);
    } else {
      // Edit: We update the array reference
      const index = flow.actions.findIndex(a => a.id == originalId);
      if (index !== -1) {
        flow.actions[index] = action;
      }
    }
  }

  removeAction(flowId, actionId) {
    const flow = this.flows.find(f => f.id == flowId);
    if (!flow) {
      console.error(`Flow with ID ${flowId} not found.`);
      return false;
    }
    const action = flow.actions.find(a => a.id == actionId);
    if (!action) {
      console.error(`Action with ID ${actionId} not found.`);
      return false;
    }
    if (action.flow_success_id) {
      const okFlow = this.flows.find(f => f.id === action.flow_success_id);
      if (okFlow) {
        // Move the actions to parent flow
        okFlow.actions.forEach(a => flow.actions.push(a));
      }
      // Remove success and error flows
      const okFlowIndex = this.flows.findIndex(f => f.id === action.flow_success_id);
      if (okFlowIndex !== -1) {
        this.flows.splice(okFlowIndex, 1);
      }
      const errFlowIndex = this.flows.findIndex(f => f.id === action.flow_error_id);
      if (errFlowIndex !== -1) {
        this.flows.splice(errFlowIndex, 1);
      }
    }

    flow.actions = flow.actions.filter(a => a.id != actionId);
    return true;
  }
}

/**
 * Single source of truth for step-4 layout move rules (I1-I5):
 *   I1 group sections own one hidden element template; never element targets.
 *   I2 a group head's element stays in its own group, never in a nested one;
 *      a misplaced fragment can be moved back to the head's own host.
 *   I3 a plain member may move inside its group, but not into a nested group.
 *   I4 a section keeps its nearest enclosing group; a nested group stays
 *      inside its parent group and never reaches the form top level.
 *   I5 containers/templates are not drop targets; their item sections are.
 * Dropdowns and movers both use these functions; returned sections are the
 * FINAL destinations (group sections already resolved to their template).
 */
globalThis.stic_AwfMovePolicy = (() => {
  const FORM_TARGET = { id: '__form__', isFormTarget: true };

  const isGroup = s => !!s && s.isGroupSection === true;
  const isTemplate = s => !!s && s.groupTemplate === true;
  const isContainer = s => !!s && (s.containerType === 'card_tabs' || s.containerType === 'panel_tabs'
    || s.containerType === 'card_accordion' || s.containerType === 'panel_accordion');
  const templateOf = s => (isGroup(s) && Array.isArray(s.elements))
    ? s.elements.find(el => el && el.type === 'section' && el.groupTemplate === true) || null
    : null;

  const descendants = (section) => {
    const out = [];
    const walk = s => (s.elements || []).forEach(el => { if (el && el.type === 'section') { out.push(el); walk(el); } });
    walk(section);
    return out;
  };
  const parentOf = (section, sections) => {
    const find = list => {
      for (const s of list) {
        for (const el of (s.elements || [])) {
          if (el && el.type !== 'section') continue;
          if (el.id === section.id) return s;
          const found = find([el]);
          if (found) return found;
        }
      }
      return null;
    };
    return find(sections || []);
  };
  // Nearest / outermost designated group section enclosing a section (itself included)
  const nearestGroup = (section, sections) => {
    let cur = section;
    while (cur) { if (isGroup(cur)) return cur; cur = parentOf(cur, sections); }
    return null;
  };
  const outerGroup = (section, sections) => {
    let cur = section, scope = null;
    while (cur) { if (isGroup(cur)) scope = cur; cur = parentOf(cur, sections); }
    return scope;
  };
  const withinGroup = (section, sections) => !!nearestGroup(section, sections);
  const standalone = (sections) => (sections || [])
    .filter(s => !isGroup(s))
    .flatMap(s => [s, ...descendants(s).filter(w => !withinGroup(w, sections))]);

  const hostOfBlock = (blockId, sections) => {
    const find = type => {
      for (const section of (sections || [])) {
        const walk = s => {
          if ((s.elements || []).some(e => e && e.type === type && e.ref_id === blockId)) return s;
          for (const e of (s.elements || [])) {
            if (e && e.type === 'section') { const found = walk(e); if (found) return found; }
          }
          return null;
        };
        const found = walk(section);
        if (found) return found;
      }
      return null;
    };
    return find('datablock') || find('field');
  };
  // Designated group section of a block, wherever it is nested.
  const designatedOfBlock = (blockId, list) => {
    for (const section of (list || [])) {
      const walk = s => {
        if (isGroup(s) && s.groupRootBlockId === blockId) return s;
        for (const e of (s.elements || [])) {
          if (e && e.type === 'section') { const found = walk(e); if (found) return found; }
        }
        return null;
      };
      const found = walk(section);
      if (found) return found;
    }
    return null;
  };
  const resolved = (target, sections) => (isGroup(target) ? (templateOf(target) || target) : target);
  const dedupe = (list) => {
    const seen = new Set();
    return list.filter(s => { if (seen.has(s.id)) return false; seen.add(s.id); return true; });
  };

  /** FINAL destinations for a datablock/field element (no form target: elements live inside sections). */
  function elementTargets(element, fromSection, sections, dataBlocks) {
    if (!fromSection || !element) return [];
    const scope = outerGroup(fromSection, sections);
    let candidates = scope ? descendants(scope) : standalone(sections);
    if (element.type === 'datablock' || element.type === 'field') {
      const block = (dataBlocks || []).find(b => b.id === element.ref_id);
      if (block) {
        if (block.isGroupHead(dataBlocks || [])) {
          // Group-head elements stay inside their own designated group.
          const designated = designatedOfBlock(block.id, sections);
          if (designated) {
            // Crossing into a nested group would change the instance scope.
            candidates = candidates.filter(s => nearestGroup(s, sections) === designated);
          } else {
            const host = hostOfBlock(block.id, sections);
            candidates = host ? candidates.filter(s => s.id === host.id || descendants(host).some(w => w.id === s.id)) : [];
          }
        } else {
          // I3: a plain member never crosses a group boundary
          const ownGroup = nearestGroup(fromSection, sections);
          candidates = candidates.filter(s => nearestGroup(s, sections) === ownGroup);
        }
      }
    }
    return dedupe(candidates.filter(s => s.id !== fromSection.id && !isGroup(s) && !isContainer(s) && !isTemplate(s)));
  }

  /** Section where a bundled whole element must be placed. For a group head,
   *  its own structural host inside the designated template (not the section
   *  that happens to hold a misplaced fragment). */
  function bundleDestination(blockId, sections, dataBlocks) {
    const block = (dataBlocks || []).find(b => b.id === blockId);
    if (block && block.isGroupHead(dataBlocks || [])) {
      const designated = designatedOfBlock(blockId, sections);
      const template = designated ? templateOf(designated) : null;
      if (template) {
        const whole = (template.elements || []).find(el => el && el.type === 'section'
          && (el.elements || []).some(e => e && e.type === 'datablock' && e.ref_id === blockId));
        if (whole) return whole;
        const plain = (template.elements || []).find(el => el && el.type === 'section'
          && !isGroup(el) && !isTemplate(el));
        if (plain) return plain;
      }
      return hostOfBlock(blockId, sections);
    }
    return null; // plain member: keep the first fragment's section
  }

  /** Whether a block's scattered fragments may be bundled (I2/I3); the
   *  destination comes from bundleDestination(), not the first fragment. */
  function canBundle(blockId, sections, dataBlocks) {
    const hosts = [];
    for (const section of (sections || [])) {
      const walk = s => {
        (s.elements || []).forEach(el => {
          if (el && el.type === 'section') { walk(el); return; }
          if (el && el.type === 'field' && el.ref_id === blockId) hosts.push(s);
        });
      };
      walk(section);
    }
    if (hosts.length === 0) return false;
    const block = (dataBlocks || []).find(b => b.id === blockId);
    if (block && block.isGroupHead(dataBlocks || [])) {
      const designated = designatedOfBlock(blockId, sections);
      if (designated) return hosts.every(s => nearestGroup(s, sections) === designated);
      const host = hostOfBlock(blockId, sections);
      return !!host && hosts.every(s => s.id === host.id || descendants(host).some(w => w.id === s.id));
    }
    const g = nearestGroup(hosts[0], sections);
    return hosts.every(s => nearestGroup(s, sections) === g);
  }

  /** FINAL destinations for a section (group sections resolve to their template). */
  // Id of the enclosing group root when `section` is a nested group head.
  const nestedRootId = (section, dataBlocks) => {
    if (!isGroup(section)) return null;
    const block = (dataBlocks || []).find(b => b.id === section.groupRootBlockId);
    return block && block.group_root && block.group_root !== block.id ? block.group_root : null;
  };

  // Whether a section may be moved out to the form's top level.
  function canMoveSectionOut(section, sections, dataBlocks) {
    const parent = parentOf(section, sections);
    if (!parent) return false;
    if (nestedRootId(section, dataBlocks)) return false;   // subgroup stays in its parent group
    return isGroup(section) ? !withinGroup(parent, sections) : !withinGroup(section, sections);
  }

  function sectionTargets(section, sections, dataBlocks) {
    if (!section) return [];
    const ownIds = new Set([section.id, ...descendants(section).map(s => s.id)]);
    const parent = parentOf(section, sections);
    const canMoveOut = canMoveSectionOut(section, sections, dataBlocks);
    if (isGroup(section)) {
      const enclosingRoot = nestedRootId(section, dataBlocks);
      if (enclosingRoot) {
        // A nested group stays in its parent group's own level: never in a
        // sibling subgroup, a standalone section, or the top level.
        const home = designatedOfBlock(enclosingRoot, sections);
        const universe = home ? [home, ...descendants(home)] : [];
        const targets = universe
          .filter(s => !ownIds.has(s.id) && (s === home || !isGroup(s)) && !isTemplate(s)
            && nearestGroup(s, sections) === home
            && s.id !== parent?.id && s.id !== section.id)
          .map(s => resolved(s, sections))
          .filter(s => !ownIds.has(s.id) && s.id !== parent?.id && s.id !== section.id);
        return dedupe(targets);
      }
      const targets = standalone(sections)
        .filter(s => !ownIds.has(s.id) && !withinGroup(s, sections))
        .filter(s => s.id !== parent?.id && s.id !== section.id && !ownIds.has(s.id));
      return canMoveOut ? [...targets, FORM_TARGET] : targets;
    }
    const scope = outerGroup(section, sections);
    const universe = scope ? [scope, ...descendants(scope)] : standalone(sections);
    const ownGroup = nearestGroup(section, sections);
    let targets = universe.filter(s => !ownIds.has(s.id) && !isTemplate(s)
      && (!parent || s.id !== parent.id)
      && nearestGroup(s, sections) === ownGroup);
    // A section that is already a direct child of the template must not be
    // offered the group section itself (it is its own parent's container).
    const template = scope ? templateOf(scope) : null;
    if (scope && template && parent && parent.id === template.id) targets = targets.filter(s => s.id !== scope.id);
    targets = dedupe(targets.map(s => resolved(s, sections))
      // Filter AFTER resolution: a group-section target that resolves to the
      // node's own parent (or to its subtree) must not be offered — otherwise
      // the dropdown shows a single "target" that is the current location.
      .filter(s => !ownIds.has(s.id) && (!parent || s.id !== parent.id) && s.id !== section.id));
    return canMoveOut ? [...targets, FORM_TARGET] : targets;
  }

  return {
    FORM_TARGET, isGroup, isTemplate, withinGroup, resolved,
    elementTargets, sectionTargets, canMoveSectionOut, canBundle, bundleDestination,
  };
})();

/**
 * Shared step-2 group rules: dependency, membership, eligibility and adoption.
 * UI filters and the corresponding mutations use these predicates.
 */
globalThis.stic_AwfGroupPolicy = (() => {
  const isHead = (b, blocks) => !!b && b.isGroupHead(blocks || []);

  const fieldRefs = (b, targetId) => (b?.fields || []).filter(f => f.type === 'relate'
    && (f.value === targetId || (f.value_type === 'dataBlock' && f.value === targetId)));
  const hasMandatoryFk = (b, targetId) => fieldRefs(b, targetId).some(f => f.required || f.required_in_form);

  const relNames = (a, b) => {
    const names = new Set();
    if (!a || !b) return names;
    (a.relationships || []).forEach(r => { if (r.related_datablock_id === b.id) names.add(r.name); });
    (b.relationships || []).forEach(r => { if (r.related_datablock_id === a.id) names.add(r.name); });
    return names;
  };
  // Unknown/missing metadata means N-M (SuiteCRM default), as before.
  const isNamedNM = (name, a, b) => {
    const meta = utils.getModuleInformation(a?.module)?.relationships?.[name]
      || utils.getModuleInformation(b?.module)?.relationships?.[name];
    const type = meta?.relationship_type || meta?.type;
    return !(type === 'one-to-many' || type === '1-N' || type === 'one-to-one' || type === '1-1');
  };
  const isNM = (a, b) => [...relNames(a, b)].some(name => isNamedNM(name, a, b));

  const groupIds = (b, blocks) => {
    const ids = new Set();
    let cur = b;
    while (cur && !ids.has(cur.id)) {
      ids.add(cur.id);
      cur = (blocks || []).find(x => x.id === cur.group_root);
    }
    return ids;
  };
  const willBeInGroup = (block, other, blocks) => {
    if (!block || !other || block.id === other.id) return true;
    if (block.hasAncestor(other, blocks)) return true;   // ancestor in the same chain
    if (!block.isOrWillBeInGroup(other, blocks)) return false;
    for (const id of groupIds(block, blocks)) if (other.isExcludedFromGroup(id)) return false;
    return true;
  };
  // External incoming dependency: excludes blocks that are in/will be in the
  // group and blocks explicitly excluded from it. mandatoryOnly uses the
  // unified mandatory-FK definition (required OR required_in_form).
  const externalIncoming = (block, blocks, mandatoryOnly = false) => (blocks || []).some(other => {
    if (!other || other.id === block.id) return false;
    if (willBeInGroup(block, other, blocks)) return false;
    return mandatoryOnly ? hasMandatoryFk(other, block.id) : other.isRelationalChild(block.id, blocks);
  });

  const canJoin = (parent, child, blocks) => {
    // Plain members add no loop level and may join optional groups at any depth.
    if (!isHead(parent, blocks)) return false;
    if (!child || child.id === parent.id || isHead(child, blocks)) return false;
    if (parent.isDescendant(child.id, blocks)) return false;
    const parentGroupRoot = (parent.group_root && parent.group_root !== parent.id) ? parent.group_root : null;
    if (!child.is_root && !(parentGroupRoot && child.group_root === parentGroupRoot)) return false;
    const groupBlocks = [parent, ...parent.getDescendants(blocks)];
    const related = groupBlocks.some(g => child.isRelationalChild(g.id, blocks) || g.isRelationalChild(child.id, blocks));
    const nmWithGroup = groupBlocks.some(g => g.id !== child.id && isNM(g, child));
    return child.isUnlinked || nmWithGroup || related;
  };

  const canAdoptHead = (head, joinUnder, blocks) => {
    if (!head || !joinUnder || head.id === joinUnder.id) return false;
    const prev = head.group_root;
    head.group_root = joinUnder.id;
    try {
      // Optional depth is unlimited; repeatable depth remains capped at two.
      const subtree = [head, ...head.getDescendants(blocks)];
      if (subtree.some(b => b.is_repeatable && b.countRepeatableLevel(blocks) > 2)) return false;
      if (head.is_repeatable && !head.canBeRepeatable(blocks)) return false;
      return true;
    } finally {
      head.group_root = prev;
    }
  };

  const groupTitle = (block, blocks) => [block, ...block.getGroupMembersSorted(blocks)]
    .map(b => (b.text || '').trim()).filter(t => t.length > 0).join(' + ');

  return { isHead, hasMandatoryFk, isNamedNM, isNM, willBeInGroup, externalIncoming, canJoin, canAdoptHead, groupTitle };
})();
