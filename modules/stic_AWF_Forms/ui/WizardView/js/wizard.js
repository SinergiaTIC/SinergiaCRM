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

function wizardForm() {
  return {
    navigation: {
      step: 1,
      // Explicit definition of wizard steps
      stepsList: [
        { id: 1, label: 'LBL_WIZARD_TITLE_STEP1', desc: 'LBL_WIZARD_DESC_STEP1', icon: 'suitepicon-action-info' },          // General
        { id: 2, label: 'LBL_WIZARD_TITLE_STEP2', desc: 'LBL_WIZARD_DESC_STEP2', icon: 'suitepicon-module-fields' },        // Fields
        { id: 3, label: 'LBL_WIZARD_TITLE_STEP3', desc: 'LBL_WIZARD_DESC_STEP3', icon: 'suitepicon-module-aow-workflow' },  // Logic
        { id: 4, label: 'LBL_WIZARD_TITLE_STEP4', desc: 'LBL_WIZARD_DESC_STEP4', icon: 'suitepicon-module-layouts' },       // Design
        { id: 5, label: 'LBL_WIZARD_TITLE_STEP5', desc: 'LBL_WIZARD_DESC_STEP5', icon: 'suitepicon-module-overview' }       // Publish
      ],
      get totalSteps() { return this.stepsList.length; }
    },

    bean: STIC.record || {},
    formConfig: {},
    init() {
      const toIso = (dateStr) => {
        if (!dateStr) return '';
        
        // If it already comes in ISO format (YYYY-...), we just fix the space
        if (dateStr.match(/^\d{4}-\d{2}-\d{2}/)) {
          return dateStr.replace(' ', 'T').substring(0, 16);
        }
            
        // If it comes in European format (DD/MM/YYYY HH:MM): Day(1) / Month(2) / Year(3) Space_or_T Time(4)
        const parts = dateStr.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})[\sT](\d{1,2}:\d{2})/);
        if (parts) {
          // Rebuild: YYYY-MM-DDTHH:MM
          return `${parts[3]}-${parts[2].padStart(2,'0')}-${parts[1].padStart(2,'0')}T${parts[4]}`;
        }
            
        return dateStr;
      };

      // Convert date format in bean to html format
      if (this.bean && this.bean.start_date) {
        this.bean.start_date = toIso(this.bean.start_date);
      }
      if (this.bean && this.bean.end_date) {
        this.bean.end_date = toIso(this.bean.end_date);
      }

      this.$watch('bean.processing_mode', (newMode, oldMode) => {
        // Gateway payment methods configured in a block REQUIRE synchronous processing — switching to async is BLOCKED, never silently accepted.
        if (newMode === 'async' && oldMode !== 'async') {
          const gatewayRouted = this.formConfig.data_blocks.some(b => b.getPlatformCoverage().length > 0);
          if (gatewayRouted) {
            this.bean.processing_mode = oldMode; // block the switch
            alert(utils.translate('LBL_PAYMENT_ROUTING_ASYNC_CONFLICT'));
            return;
          }
        }
        this.formConfig.reconcilePaymentActions(newMode);
        this.formConfig.prepareProcessingMode(newMode);
      });

      // Auto-manage CheckSessionAction based on form_type
      this.$watch('bean.form_type', (newType, oldType) => {
        if (newType === oldType) return;
        const config = this.formConfig;
        if (newType === 'crm') {
          const mainFlow = config.flows.find(f => f.id == '0');
          if (mainFlow && !mainFlow.actions.some(a => a.name === 'CheckSessionAction')) {
            const actionDef = utils.getDefinedAction('CheckSessionAction');
            if (actionDef) {
              config.addAction(actionDef, {}, '0');
            }
          }
        } else {
          config.flows.forEach(flow => {
            flow.actions = flow.actions.filter(a => a.name !== 'CheckSessionAction');
          });
        }
      });

      // Quill Editor Modal Component
      Alpine.data('quillEditorModal', () => ({
        editor: null,

        init() {
          this.$watch('$store.htmlEditor.isOpen', (isOpen) => {
            if (isOpen) {
              if (this.$store.htmlEditor.mode === 'visual') {
                this.$nextTick(() => this.initQuill());
              }
            } else {
              this.destroyQuill();
            }
          });

          // Switching to the raw-HTML editor captures the current visual HTML
          // and tears Quill down; switching back re-initialises it from the
          // stored HTML. This is what lets the source keep advanced markup
          // (image sizes, remote src…) that Quill would otherwise normalise away.
          this.$watch('$store.htmlEditor.mode', (mode) => {
            if (!this.$store.htmlEditor.isOpen) return;
            if (mode === 'html') {
              this.captureQuillContent();
              this.destroyQuill();
            } else {
              this.$nextTick(() => this.initQuill());
            }
          });
        },

        // Pull the current visual HTML into the store before leaving visual mode
        captureQuillContent() {
          if (!this.editor) return;
          let html = this.editor.root.innerHTML;
          if (html === '<p><br></p>') html = '';
          this.$store.htmlEditor.content = html;
        },

        destroyQuill() {
          if (!this.editor) return;
          this.editor = null;
          window._quillModalEditor = null;
          const toolbar = this.$refs.editor.previousElementSibling;
          if (toolbar && toolbar.classList.contains('ql-toolbar')) {
            toolbar.remove();
          }
          this.$refs.editor.className = '';
          this.$refs.editor.innerHTML = '';
        },

        initQuill() {
          if (this.editor) return;
          if (typeof Quill === 'undefined') {
            console.error("Quill JS not loaded");
            return;
          }

          this.$refs.editor.innerHTML = '';

          const Align = Quill.import('attributors/style/align');
          const Background = Quill.import('attributors/style/background');
          const Color = Quill.import('attributors/style/color');
          const Font = Quill.import('attributors/style/font');
          const Size = Quill.import('attributors/style/size');
          
          Quill.register(Align, true);
          Quill.register(Background, true);
          Quill.register(Color, true);
          Quill.register(Font, true);
          Quill.register(Size, true);

          const toolbarOptions = [
            [{'header': [1, 2, 3, false] }], 
            ['bold', 'italic', 'underline', 'strike'],
            [{'list': 'ordered'}, { 'list': 'bullet' }],
            [{'align': [] }],
            [{'color': [] }, { 'background': [] }],
            ['link', 'image', 'clean'],
          ];

          const content = Alpine.store('htmlEditor').content;
          if (content) {
            this.$refs.editor.innerHTML = content;
          }

          this.editor = new Quill(this.$refs.editor, {
            theme: 'snow',
            modules: {
              toolbar: {
                container: toolbarOptions,
              }
            }
          });

          window._quillModalEditor = this.editor;
        }
      }));

      // Store for HTML Editor Modal
      if (!Alpine.store('htmlEditor')) {
        Alpine.store('htmlEditor', {
          isOpen: false,
          type: '',
          mode: 'visual',   // 'visual' (Quill) | 'html' (raw source)
          content: '',
          originalContent: '',

          get title() {
            if (this.type === 'header') {
              return utils.translate('LBL_LAYOUT_HEADER');
            }
            return utils.translate('LBL_LAYOUT_FOOTER');
          },

          get formConfig() {
            return window.alpineComponent.formConfig;
          },

          // Label of the button that toggles between the visual editor and the
          // raw-HTML source editor
          get modeButtonLabel() {
            return this.mode === 'html'
              ? utils.translate('LBL_HTML_EDITOR_EDIT_VISUAL')
              : utils.translate('LBL_HTML_EDITOR_EDIT_HTML');
          },

          open(type) {
            this.type = type;
            this.content = type === 'header' ? this.formConfig.layout.header_html : this.formConfig.layout.footer_html;
            this.originalContent = this.content;
            this.mode = 'visual';
            this.isOpen = true;
          },

          toggleMode() {
            this.mode = this.mode === 'html' ? 'visual' : 'html';
          },

          save() {
            // In visual mode the source of truth is Quill; in HTML mode it is the
            // textarea bound to `content`, stored as-is (no normalisation).
            if (this.mode !== 'html') {
              const quill = window._quillModalEditor;
              if (quill) {
                let html = quill.root.innerHTML;
                if (html === '<p><br></p>') html = '';
                this.content = html;
              }
            }

            if (this.type === 'header') {
              this.formConfig.layout.header_html = this.content;
            } else {
              this.formConfig.layout.footer_html = this.content;
            }

            this.isOpen = false;
          },

          cancel() {
            this.isOpen = false;
          }
        });
      }
    },

    async initWizard() {
      // Set Context accessible
      window.alpineComponent = this;

      // Set config object
      let jsonString = "{}";
      if (this.bean?.configuration) {
        jsonString = this.bean.configuration;
        // Decode HTML entities (&quot; -> ", &#039; -> ') until stable, to handle
        // values that arrive single or double encoded from the server
        if (typeof jsonString === 'string' && jsonString.includes('&')) {
          for (let i = 0; i < 3; i++) {
            const decoded = new DOMParser().parseFromString(jsonString, 'text/html').documentElement.textContent;
            if (decoded === jsonString) break;
            jsonString = decoded;
          }
        }
      }
      try {
        this.formConfig = stic_AwfConfiguration.fromJSON(jsonString);
      } catch (e) {
        console.error("Error parsing JSON:", e);
        console.log("Bad JSON String:", jsonString);
        // Fallback to empty config if parsing fails: Lock save
        alert(utils.translate('LBL_WIZARD_FORM_CORRUPTED_WARNING_MESSAGE'));
        this.formConfig = new stic_AwfConfiguration();
        this.isReadOnly = true;
      }

      if (this.bean?.form_type === 'crm') {
        const mainFlow = this.formConfig.flows.find(f => f.id == '0');
        if (mainFlow && !mainFlow.actions.some(a => a.name === 'CheckSessionAction')) {
          const actionDef = utils.getDefinedAction('CheckSessionAction');
          if (actionDef) {
            this.formConfig.addAction(actionDef, {}, '0');
          }
        }
      }
     

      // Load current Step
      WizardNavigation.loadStep();
    },
      // ===== Payment methods availability (shared helpers — defined on the root
      // component so every nested Alpine scope reaches them through scope chaining) =====

      /**
       * Availability info of an option for the payment_method field of a
       * stic_Payment_Commitments block, against the backend whitelist (STIC.paymentMethodsAvailability).
       * @returns {available: boolean, reason?: 'not_implemented'|'not_configured'|'unmapped'}
       */
      paymentOptionAvailability(block, field, option) {
        if (!block || !field || field.name !== 'payment_method' || !block.module || block.module !== 'stic_Payment_Commitments') {
          return { available: true };
        }
        if (typeof STIC === 'undefined' || !STIC.paymentMethodsAvailability) {
          return { available: true }; // whitelist unavailable: fail open
        }
        const value = (option?.value ?? '') + '';
        if (value === '') {
          // The empty option is the "no selection" placeholder: neutral, never classified
          return { available: true };
        }
        if (STIC.paymentMethodsAvailability.availableMethods.includes(value)) {
          return { available: true };
        }
        const reason = STIC.paymentMethodsAvailability.unavailableMethods[value] || 'not_implemented';
        return { available: false, reason: reason };
      },

      paymentOptionUnavailable(block, field, option) {
        return !this.paymentOptionAvailability(block, field, option).available;
      },

      paymentOptionReason(block, field, option) {
        const info = this.paymentOptionAvailability(block, field, option);
        if (info.available) return '';
        return info.reason === 'not_configured'
          ? utils.translate('LBL_PAYMENT_OPTION_NOT_CONFIGURED')
          : utils.translate('LBL_PAYMENT_OPTION_PENDING_INTEGRATION');
      },

      /**
       * DISPLAY value of the Show/Hide switch. Unavailable payment methods always
       * DISPLAY off (and sort as hidden) WITHOUT mutating the saved is_visible — no silent
       * JSON mutation; the published form is already filtered by the whitelist (FHG).
       */
      paymentOptionDisplayOn(block, field, option) {
        if (this.paymentOptionUnavailable(block, field, option)) {
          return false;
        }
        return !!(option?.is_visible);
      },

      /**
       * Show/Hide change handler — unavailable payment methods are never mutated.
       */
      paymentOptionVisibilityChanged(block, field, option, checked) {
        if (this.paymentOptionUnavailable(block, field, option)) {
          return; // presentation-only switch: the saved is_visible stays untouched
        }
        option.is_visible = !!checked;
      },

      /**
       * Contextual notice LINES for the payment_method field (rendered as a list):
       * - instance-wide split: pending integrations / unconfigured gateways (kept)
       * - NEW: number of methods configured in THIS FORM that are not available
       * - NEW: number of methods whose gateway IS configured in the instance but whose
       *   integration is not available
       * - NEW: generic notice that the impossible methods have been disabled
       * @returns {string[]}
       */
      paymentAvailabilityBannerLines(block, field) {
        if (!block || !field || field.name !== 'payment_method' || !block.module || block.module !== 'stic_Payment_Commitments') {
          return [];
        }
        if (typeof STIC === 'undefined' || !STIC.paymentMethodsAvailability) return [];
        const availability = STIC.paymentMethodsAvailability;
        const lines = [];

        if (availability.hasPendingIntegrations || availability.hasUnconfiguredGateways) {
          const pending = Object.values(availability.unavailableMethods).filter(r => r === 'not_implemented').length;
          const unconfigured = Object.values(availability.unavailableMethods).filter(r => r === 'not_configured').length;
          lines.push(utils.translate('LBL_PAYMENT_ROUTING_AVAILABLE_INFO').replace('{pending}', pending).replace('{unconfigured}', unconfigured));
        }

        // Form-level: configured (visible) options of this field that are not available
        const formUnavailable = (field.value_options || []).filter(o =>
            (o.value ?? '') !== '' && o.is_visible && !availability.availableMethods.includes((o.value ?? '') + '')).length;
        if (formUnavailable > 0) {
          lines.push(utils.translate('LBL_PAYMENT_ROUTING_FORM_UNAVAILABLE').replace('{n}', formUnavailable));
        }

        // Instance-level: methods whose gateway IS configured but whose integration is not available
        const configuredUnavailable = (availability.configuredButUnavailableMethods || []).length;
        if (configuredUnavailable > 0) {
          lines.push(utils.translate('LBL_PAYMENT_ROUTING_CONFIGURED_UNAVAILABLE').replace('{n}', configuredUnavailable));
        }

        // Generic notice: the impossible methods have been disabled
        if (lines.length > 0) {
          lines.push(utils.translate('LBL_PAYMENT_ROUTING_DISABLED_NOTICE'));
        }
        return lines;
      },

  };
}

/**
 * Class that manages the navigation between steps of the wizard, 
 * including loading step content, validating steps, and saving progress.
 */
class WizardNavigation {
  static cacheSteps = [];
  static cacheDebug = null;

  static async loadStep() {
    const step = window.alpineComponent.navigation.step;
    const totalSteps = window.alpineComponent.navigation.totalSteps;

    if (step <= 0 || step > totalSteps) {
      return;
    }

    // Find step info
    const stepInfo = window.alpineComponent.navigation.stepsList.find(s => s.id == step);

    // Step title, icon and description
    $("#wizard-section-title").text(utils.translate(stepInfo.label));
    $("#wizard-step-icon").attr("class", "suitepicon " + stepInfo.icon + " me-2 align-middle");
    $("#wizard-section-desc").text(utils.translate(stepInfo.desc));

    // Step content
    const assetVersion = globalThis.STIC?.awfAssetVersion
      ? `?v=${encodeURIComponent(globalThis.STIC.awfAssetVersion)}`
      : '';
    if (!(step in WizardNavigation.cacheSteps)) {
      WizardNavigation.cacheSteps[step] = await (
        await fetch(`modules/stic_AWF_Forms/ui/WizardView/steps/step${step}.html${assetVersion}`)
      ).text();
    }
    let $el = document.getElementById("wizard-step-container");
    $el.innerHTML = WizardNavigation.cacheSteps[step];

    // Debug options
    if (!(WizardNavigation.cacheDebug)) {
      WizardNavigation.cacheDebug = await (
        await fetch(`modules/stic_AWF_Forms/ui/WizardView/steps/debug.html${assetVersion}`)
      ).text();
    }
    let $elDebug = document.getElementById("debug-container");
    if ($elDebug) {
      $elDebug.innerHTML = WizardNavigation.cacheDebug;
    }

    // Initialize Alpine.js over new content
    Alpine.initTree($el);
  }

  static enabled(action) {
    const step = window.alpineComponent.navigation.step;
    const totalSteps = window.alpineComponent.navigation.totalSteps;

    if (action == "prev") {
      return step > 1;
    }
    if (action == "next") {
      return step < totalSteps;
    }
  }

  static goToStep(targetStep) {
    const currentStep = window.alpineComponent.navigation.step;
    if (targetStep === currentStep) return;

    // If going back, no need to validate
    if (targetStep < currentStep) {
      window.alpineComponent.navigation.step = targetStep;
      WizardNavigation.loadStep();
      return;
    }

    // If going forward, validate the current step
    if (WizardNavigation.validateCurrentStep()) {
      window.alpineComponent.navigation.step = targetStep;

      // Regenerate automatic actions when entering Step 3 to reflect current data block configuration
      if (targetStep === 3 && !window.alpineComponent.isReadOnly) {
        window.alpineComponent.formConfig.regenerateAutomaticActions();
      }

      WizardNavigation.autoSave();
      WizardNavigation.loadStep();
    }
  }

  static validateCurrentStep() {
    let allOk = true;

    // HTML5 standard validation
    const stepForms = document.querySelectorAll("#wizard-step-container form.needs-validation");
    if (stepForms.length > 0) {
      stepForms.forEach(function (f) {
        if (!f.reportValidity()) {
          allOk = false;
        }
      });
    }

    // Step-specific logical validation
    const currentStep = window.alpineComponent.navigation.step;
    // Step 2: At least one data block must exist
    if (currentStep === 2) {
      if (window.alpineComponent.formConfig.data_blocks.length === 0) {
        alert(utils.translate('LBL_ERROR_NO_DATABLOCKS'));
        allOk = false;
      }
    }

    stepForms.forEach(function (f) {
      if (!f.reportValidity()) {
        allOk = false;
      }
    });
    return allOk;
  }

  static prev() {
    if (WizardNavigation.enabled("prev")) {
      WizardNavigation.goToStep(window.alpineComponent.navigation.step - 1);
    }
  }

  static next() {
    if (WizardNavigation.enabled("next")) {
      WizardNavigation.goToStep(window.alpineComponent.navigation.step + 1);
    }
  }

  static async autoSave() {
    if (window.alpineComponent.isReadOnly) return;
    window.alpineComponent.formConfig.syncLayoutWithDataBlocks();

    const response = await fetch("index.php?module=stic_AWF_Forms&action=saveDraft", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        bean: window.alpineComponent.bean,
        config: window.alpineComponent.formConfig.toJSONString(),
        step: window.alpineComponent.navigation.step,
      }),
    });

    // Check for http errors
    if (response.ok) {
      // Read response body as text (SuiteCRM add html code to every action response)
      const responseText = await response.text();
      const lines = responseText.split("\n").filter((line) => line.trim() !== "");

      // Get the last line of the array: The json with the data from server
      const lastLine = lines[lines.length - 1];
      const data = JSON.parse(lastLine);

      if (data.success) {
        // Update local data
        window.alpineComponent.bean.id = data.id;
      }
    }
  }

  static finish() {
    window.alpineComponent.formConfig.syncLayoutWithDataBlocks();
    if (!this.isReadOnly) {
      // Blocking validation before saving/publishing — routed payment blocks
      // must reference available payment methods (implemented + configured strategies).
      const routingErrors = window.alpineComponent.formConfig.getRoutingValidationErrors();
      if (routingErrors.length > 0) {
        alert(utils.translate('LBL_PAYMENT_ROUTING_SAVE_BLOCKED') + '\n\n- ' + routingErrors.join('\n- '));
        return;
      }
      fetch("index.php?module=stic_AWF_Forms&action=finalizeConfig", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          bean: window.alpineComponent.bean,
          config: window.alpineComponent.formConfig.toJSONString(),
          step: window.alpineComponent.navigation.step,
        }),
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          window.location.href = data.redirectUrl; 
        } else {
          console.error('Error saving form:', data.message);
        }
      });
    }
  }
}

// Access configuration examples:
// window.alpineComponent.formConfig
// window.alpineComponent.bean.base_module

function set_wizard_assigned_user(popup_reply_data) {
  window.alpineComponent.bean.assigned_user_id = popup_reply_data.name_to_value_array.assigned_user_id;
  window.alpineComponent.bean.assigned_user_name = popup_reply_data.name_to_value_array.assigned_user_name;
}


function handle_open_popup(popup_reply_data) {
  const appendMode = window.__awfPopupAppend === true;
  window.__awfPopupAppend = false;
  const mergeIds = (existingVal, newIds) => {
    const existing = (existingVal || '').split('|').map((s) => s.trim()).filter((s) => s !== '');
    const merged = [...existing];
    (newIds || []).forEach((id) => {
      const cleanId = (id || '').toString().trim();
      if (cleanId !== '' && !merged.includes(cleanId)) {
        merged.push(cleanId);
      }
    });
    return merged.join('|');
  };
  if (popup_reply_data.name_to_value_array) {
    Object.entries(popup_reply_data.name_to_value_array).forEach(el => {
      let decodedVal = typeof el[1] === 'string' ? utils.decodeHTMLString(el[1]) : el[1];
      $(`#${el[0]}`).val(decodedVal);
      $(`#${el[0]}`)[0].dispatchEvent(new Event('input', { bubbles: true }));
    })
  }
  if (popup_reply_data.selection_list) {
    const idField = popup_reply_data.passthru_data.id;
    const newIds = Object.values(popup_reply_data.selection_list);
    if (popup_reply_data.select_entire_list == 1 && popup_reply_data.current_query_by_page) {
      $.ajax({
        url: 'index.php',
        data: {
          module: 'stic_AWF_Forms',
          action: 'getAllPopupIds',
          current_query_by_page: popup_reply_data.current_query_by_page
        },
        dataType: 'json',
        async: false,
        success: function(response) {
          const fetchedIds = (response.success && response.ids) ? response.ids : newIds;
          if (appendMode) {
            $(`#${idField}`).val(mergeIds($(`#${idField}`).val(), fetchedIds));
          } else {
            $(`#${idField}`).val((fetchedIds || []).join("|"));
          }
        },
        error: function() {
          if (appendMode) {
            $(`#${idField}`).val(mergeIds($(`#${idField}`).val(), newIds));
          } else {
            $(`#${idField}`).val(newIds.join("|"));
          }
        }
      });
    } else {
      if (appendMode) {
        $(`#${idField}`).val(mergeIds($(`#${idField}`).val(), newIds));
      } else {
        $(`#${idField}`).val(newIds.join("|"));
      }
    }
    $(`#${idField}`)[0].dispatchEvent(new Event('input', { bubbles: true }));
  }
}

/**
 * Class that manages the logic of the second step of the wizard, 
 * which includes the management of data block relationships and the field editor.
 */
class WizardStep2 {
  static mainStep2xData() {
    return {
      init() {
        // Store for the Datablock relationship management
        if (!Alpine.store('dataBlockRelationships')) {
          Alpine.store('dataBlockRelationships', {
            get formConfig() { return window.alpineComponent.formConfig; },
            get data_blocks() { return this.formConfig.data_blocks; },

            get dataBlockRelationships() { 
              return this.formConfig.getAllDataBlockRelationships(); 
            },
            resetDataBlockRelationships() {},
            usedDatablockRelationships(datablockId) {
              if (!datablockId || !this.dataBlockRelationships[datablockId]) return [];
              return this.dataBlockRelationships[datablockId].filter(r => r.datablock_orig != '' && r.datablock_dest != '');
            },
            unusedDatablockRelationships(datablockId) {
              if (!datablockId || !this.dataBlockRelationships[datablockId]) return [];
              let block = this.data_blocks.find(d => d.id == datablockId);
              if (!block) return [];
              let moduleInfo = utils.getModuleInformation(block.module);
              let seen = new Set();
              return this.dataBlockRelationships[datablockId].filter(r => {
                if (seen.has(r.name)) return false;
                // Check if this block is the N side: it has a relate field, or relationship metadata marks it as 1-N
                let hasRelateField = moduleInfo && Object.values(moduleInfo.fields).some(f => f.type === 'relate' && f.options === r.name);
                if (!hasRelateField) {
                  // Fallback: check relationship metadata for virtual 1-N
                  let relData = moduleInfo?.relationships?.[r.name];
                  if (relData?.type === '1-N' || relData?.relationship_type === 'one-to-many') {
                    // Block is N side if its module matches module_orig
                    if (relData.module_orig === block.module) hasRelateField = true;
                  }
                }
                if (!hasRelateField) {
                  seen.add(r.name);
                  return true;
                }
                // For self-referencing (hasRelateField on both sides), only hide if the block
                // is the initiator (role !== 'target'), not when it's the target (1 side).
                let isUsed = block.relationships.some(br => br.name === r.name && br.role !== 'target');
                if (!isUsed) {
                  seen.add(r.name);
                  return true;
                }
                return false;
              });
            },
            addDataBlockRelationship(datablockId, relName, relatedDatablockId, newDatablockText) {
              return this.formConfig.addDataBlockRelationship(datablockId, relName, relatedDatablockId, newDatablockText);
            },
            deleteRelationship(datablockId, relName, relatedDatablockId) {
              this.formConfig.deleteRelationship(datablockId, relName, relatedDatablockId);
            },
            getRelationshipTypeLabel(datablockId, relName, otherDatablockId, origDatablockId) {
              let block = this.data_blocks.find(d => d.id == datablockId);
              if (!block) return 'N\u2009\u27f7\u2009M';
              let otherBlock = this.data_blocks.find(d => d.id == otherDatablockId);
              let moduleInfo = utils.getModuleInformation(block.module);
              let otherModuleInfo = otherBlock ? utils.getModuleInformation(otherBlock.module) : null;
              let hasRelateField = moduleInfo && Object.values(moduleInfo.fields).some(f => f.type === 'relate' && f.options === relName);
              let otherHasRelateField = otherModuleInfo && Object.values(otherModuleInfo.fields).some(f => f.type === 'relate' && f.options === relName);
              if (hasRelateField && otherHasRelateField && block.module === otherBlock?.module) {
                return datablockId === origDatablockId ? 'N\u2009\u27f6\u20091' : '1\u2009\u27f5\u2009N';
              }
              if (hasRelateField && !otherHasRelateField) return 'N\u2009\u27f6\u20091';
              if (!hasRelateField && otherHasRelateField) return '1\u2009\u27f5\u2009N';
              if (hasRelateField && otherHasRelateField) return '1\u2009\u27f7\u20091';
              // Fallback: check relationship metadata for virtual/inverse virtual relationships
              let relData = moduleInfo?.relationships?.[relName];
              if (!relData && otherModuleInfo) relData = otherModuleInfo.relationships?.[relName];
              if (relData?.type === '1-N' || relData?.relationship_type === 'one-to-many') {
                if (relData.module_orig === block.module) return 'N\u2009\u27f6\u20091';
                if (relData.module_dest === block.module) return '1\u2009\u27f5\u2009N';
              }
              return 'N\u2009\u27f7\u2009M';
            },
            getAvailableDataBlocksForRelationship(datablockId, relName) { 
              return this.formConfig.getAvailableDataBlocksForRelationship(datablockId, relName);
            },
            suggestNewDestDataBlockText(origDatablockId, relName) {
              return this.formConfig.suggestDataBlockText(this.formConfig.getRelationshipModule(origDatablockId, relName));
            },
            _relArrow(datablockId, relName, otherBlock, initiatorId) {
              let block = this.data_blocks.find(d => d.id == datablockId);
              if (!block) return '⟷';
              let moduleInfo = utils.getModuleInformation(block.module);
              let otherModuleInfo = otherBlock ? utils.getModuleInformation(otherBlock.module) : null;
              let hasRelateField = moduleInfo && Object.values(moduleInfo.fields).some(f => f.type === 'relate' && f.options === relName);
              let otherHasRelateField = otherModuleInfo && Object.values(otherModuleInfo.fields).some(f => f.type === 'relate' && f.options === relName);
              if (hasRelateField && otherHasRelateField && block.module === otherBlock?.module) {
                return datablockId === initiatorId ? '⟶' : '⟵';
              }
              if (hasRelateField && !otherHasRelateField) return '⟶';
              if (!hasRelateField && otherHasRelateField) return '⟵';
              // Fallback: check relationship metadata for virtual relationships
              let relData = moduleInfo?.relationships?.[relName];
              if (!relData && otherModuleInfo) relData = otherModuleInfo.relationships?.[relName];
              if (relData?.type === '1-N' || relData?.relationship_type === 'one-to-many') {
                if (relData.module_orig === block.module) return '⟶';
                if (relData.module_dest === block.module) return '⟵';
              }
              return '⟷';
            },
            getRelText(datablockId, rel) {
              let block = this.data_blocks.find(d => d.id == datablockId);
              if (!block || !rel) return rel?.text || '';
              let otherBlockId = rel.datablock_orig == datablockId ? rel.datablock_dest : rel.datablock_orig;
              let otherBlock = this.data_blocks.find(d => d.id == otherBlockId);
              if (!otherBlock) return rel.text;

              let arrow = this._relArrow(datablockId, rel.name, otherBlock, rel.initiator_id);
              return `${block.text} ${arrow} ${otherBlock.text}`;
            },
            getInvolvedBlocksText(datablockId, rel) {
              let otherBlockId = rel.datablock_orig == datablockId ? rel.datablock_dest : rel.datablock_orig;
              let block = this.data_blocks.find(d => d.id == datablockId);
              let otherBlock = this.data_blocks.find(d => d.id == otherBlockId);
              if (!block || !otherBlock) return rel.text;

              let arrow = this._relArrow(datablockId, rel.name, otherBlock, rel.initiator_id);
              return `${block.text} (${block.getModuleText()}) ${arrow} ${otherBlock.text} (${otherBlock.getModuleText()})`;
            },
          });
        }

        // Store for the Field Editor management
        if (!Alpine.store('fieldEditor')) {
          Alpine.store('fieldEditor', {
            isOpen: false,                // Indicates if the field editor is open
            isEdit: false,                // Indicates if it is edit mode (false: creation mode)
            field: new stic_AwfField(),   // Copy of the field data
            dataBlock: null,              // The data block of the field
            needDeleteOld: false,         // Indicates if it is necessary to delete the previous field before saving
            original_name: '',            // Original field name

            get isNewField() { return this.original_name === ''; },
            get formConfig() { return window.alpineComponent.formConfig; },

            /** Get the title of the field editor modal */
            get title() {
              if (!this.field) return '';

              if (this.isNewField) {
                switch (this.field.type_field) {
                  case 'form':
                    return utils.translate('LBL_FIELD_FORM_NEW');
                  case 'unlinked':
                    return utils.translate('LBL_FIELD_UNLINKED_NEW');
                  case 'fixed':
                    return utils.translate('LBL_FIELD_FIXED_NEW');
                }
              } else {
                let title = "";
                switch (this.field.type_field) {
                  case 'form':
                    title += utils.translate('LBL_FIELD_FORM') + ' » ';
                    break;
                  case 'unlinked':
                    title += utils.translate('LBL_FIELD_UNLINKED') + ' » ';
                    break;
                  case 'fixed':
                    title += utils.translate('LBL_FIELD_FIXED') + ' » ';
                }
                title += this.field.text_original;
                return title;
              }
            },

            /** Get the subtitle of the field editor modal */
            get subtitle() {
              return this.dataBlock?.text + ' - ' + this.dataBlock?.getTextDescription();
            },

            /** Get the translated title of a validator */
            getValidatorTitle(validatorName) {
                const def = utils.getDefinedAction(validatorName);
                return def ? def.title : validatorName;
            },

            /** 
            * Returns the description of the condition of a validation 
            * @param {stic_AwfFieldValidation} validation 
            * @returns {string} 
            */
            getConditionLabel(validation) {
              if (!validation.conditions || validation.conditions.length === 0) return '';
              const cond = validation.conditions[0];
              if (!cond.field_name) return '';
              
              // Get the label of the condition field
              const fieldDef = this.formConfig.getFieldDefinitionByHtmlName(cond.field_name);
              const label = fieldDef ? utils.fromFieldLabelText(fieldDef.label || fieldDef.text_original) : cond.field_name;

              // Get the formatted value of the condition value, especially for boolean fields
              let val = cond.value;
              if (fieldDef && (fieldDef.type == 'bool' || fieldDef.type == 'checkbox' || fieldDef.subtype_in_form == 'select_checkbox')) {
                if (val == '1' || val == 'true') {
                  val = utils.translate('LBL_YES');
                } else if (val == '0' || val == 'false') {
                  val = utils.translate('LBL_NO');
                }
              }
              
              return `${label} = ${val}`;
            },

            /**
             * Returns an array of objects {label, value} to be displayed in the parameters table
             */
            getValidationParamsForTable(validation) {
              if (!validation || !validation.validator || !validation.params) return [];
              
              const def = utils.getDefinedAction(validation.validator);
              if (!def) return [];
              
              return Object.entries(validation.params).map(([key, value]) => {
                const paramDef = def.parameters.find(p => p.name === key);
                
                // If it is a checkbox (boolean)
                let displayValue = value;
                if (paramDef && utils.getParameterInputType(paramDef.dataType) === 'checkbox') {
                  displayValue = value ? '☑' : '☐';
                }
                
                return {
                  label: paramDef ? utils.fromFieldLabelText(paramDef.text) : key, 
                  value: displayValue
                };
              });
            },

            /**
             * Removes a validation from the field's validations array by index
             */
            deleteValidation(index) {
                if (this.field && this.field.validations) {
                    const validation = this.field.validations[index];
                    this.field.validations.splice(index, 1);
                    // Remember the explicit deletion
                    this.field.markValidationDeleted(validation);
                }
            },

            /** 
             * Open the Modal to Create a field 
             * @param {stic_AwfDataBlock} dataBlock The Data Block 
             * @param {string} type Field type: unlinked, form, fixed 
             */
            openCreate(dataBlock, type) {
              this.isEdit = false;
              this._open(dataBlock, null, type);
            },

            /** 
             * Open the Modal to Edit a field 
             * @param {stic_AwfDataBlock} dataBlock The Data Block 
             * @param {stic_AwfField} field The field 
             */
            openEdit(dataBlock, field) {
              this.isEdit = true;
              this._open(dataBlock, field, '');
            },

            /** 
             * Open the Modal to edit or create a field 
             * @param {stic_AwfDataBlock} dataBlock The Data Block 
             * @param {stic_AwfField} fieldData The field 
             * @param {string} type Field type: unlinked, form, fixed 
             */
            _open(dataBlock, fieldData, type) {
              this.dataBlock = dataBlock;
              this.field = new stic_AwfField(fieldData || {type_field: type});
              this.original_name = this.field.name;
              this.needDeleteOld = false;
              this.isOpen = true;
            },

            /** 
             * Closes the editing mode of a field 
             */
            close() {
              this.isOpen = false;
            },

            /** 
             * Save the changes of the edition (or creation) of a field 
             */
            saveChanges() {
              if (this.isNewField) {
                this.formConfig.addDataBlockField(this.dataBlock, this.field);
              } else {
                if (this.needDeleteOld) {
                  const oldField = this.dataBlock.fields.find(f => f.name === this.original_name);
                  if (oldField) this.formConfig.deleteDataBlockField(this.dataBlock, oldField);
                  this.formConfig.addDataBlockField(this.dataBlock, this.field);
                } else {
                  this.dataBlock.updateField(this.original_name, this.field);
                }
              }
              this.formConfig.refreshGroups();
              this.close();
            },
          });
        }

        // Store for the Field Validation Editor management
        if (!Alpine.store('fieldValidationEditor')) {
          Alpine.store('fieldValidationEditor', {
            isOpen: false,                          // Indicates if the validation editor is open
            isEdit: false,                          // Indicates if it is edit mode (false: creation mode)
            validation: new stic_AwfFieldValidation(),  // Copy of the validation data
            field: null,                            // The field to which the validation belongs
            dataBlock: null,                        // The data block of the field

            applyCondition: false,                  // Indicates if condition applies
            _activeConditionFieldDef: null,         // Definition of the active condition field

            _originalValidator: null,               // Original validator to detect changes and reset params

            get formConfig() { return window.alpineComponent.formConfig; },

            /** Returns the title of the validation editor modal */
            get title() {
              if (!this.validation) return '';

              if (this.isEdit) {
                return utils.translate('LBL_FIELD_VALIDATION_EDIT');
              } else {
                return utils.translate('LBL_FIELD_VALIDATION_NEW');
              }
            },
            get fieldLabel() { return utils.fromFieldLabelText((this.field?.label ?? "") || (this.field?.text_original ?? "")); },
            get subtitle() { return `${this.dataBlock?.text} » ${this.fieldLabel}`; },

            get availableFieldsInForm() { 
              const currentFieldName = this.dataBlock?.getFieldInputName(this.field);
              return this.formConfig?.getAllFieldsInForm(currentFieldName) ?? []; 
            },
            get availableFieldsInFormForSelect() { return this.availableFieldsInForm.map(field => ({ id: field.name, label: field.text })); },

            get activeConditionFieldDef() { return this._activeConditionFieldDef; },
            get activeConditionFieldAvailableValueOptions() {return this.activeConditionFieldDef.value_options.filter(o => o.is_visible)},
            get activeConditionFieldAvailableValueOptionsForSelect() {
              return this.activeConditionFieldAvailableValueOptions.map(option => ({ id: option.value, label: option.text }));
            },

            get isBooleanCondition() {
              const def = this._activeConditionFieldDef;
              if (!def) return false;
              return def.type === 'bool' || def.type === 'checkbox' || 
                     def.subtype_in_form === 'select_checkbox' || def.subtype_in_form === 'select_switch';
            },

            get conditionInputType() {
              const def = this._activeConditionFieldDef;
              if (!def) return 'text';
              if (def.type_in_form === 'number') return 'number';
              if (def.type_in_form === 'date') {
                if (def.subtype_in_form === 'date_time') return 'time';
                if (def.subtype_in_form === 'date_datetime') return 'datetime-local';
                return 'date';
              }
              return 'text';
            },

            init() {
              Alpine.effect(() => {
                const validatorName = this.validation?.validator;
                if (validatorName && (!this.validation.message || this.validation.message === '')) {
                  const def = utils.getDefinedAction(validatorName);
                  if (def) {
                    this.validation.message = def.defaultErrorMessage ?? '';
                  }
                }
              });
            },

            updateApplyCondition(value) {
              if (value === true && this.validation) {
                  if (!this.validation.conditions || this.validation.conditions.length === 0) {
                    this.validation.conditions = [new stic_AwfCondition()];
                  }
                } else if (value === false && this.validation) {
                  if (this.validation.conditions && this.validation.conditions.length > 0) {
                    this.validation.conditions = [];
                    this.updateActiveConditionFieldDef(null);
                  }
                }
            },

            onValidatorChange() {
              // Only reset parameters if the user makes a REAL CHANGE of validator
              if (this.validation && this.validation.validator !== this._originalValidator) {
                const def = utils.getDefinedActions().find(a => a.name === this.validation.validator);
                const defaultParams = {};
                if (def && def.parameters) {
                  def.parameters.forEach(p => { defaultParams[p.name] = p.defaultValue || ''; });
                }

                this.validation.params = defaultParams;
                this.validation.message = '';
                this._originalValidator = this.validation.validator; 
              }
            },

            updateActiveConditionFieldDef(fieldName) {
              if (!fieldName || fieldName === '') {
                this._activeConditionFieldDef = null;
                return;
              }
              const newDef = this.formConfig.getFieldDefinitionByHtmlName(fieldName);
              if (this._activeConditionFieldDef && this._activeConditionFieldDef.name !== newDef?.name) {
                if (this.validation && this.validation.conditions && this.validation.conditions.length > 0) {
                  this.validation.conditions[0].value = '';
                }
              }

              const currentValue = this.validation.conditions[0]?.value;
              this._activeConditionFieldDef = this.formConfig.getFieldDefinitionByHtmlName(fieldName);

              if (this._activeConditionFieldDef && currentValue !== undefined && currentValue !== null) {
                // Force reactivity to get the correct value
                if (this._activeConditionFieldDef) {
                  const currentValue = this.validation.conditions[0]?.value;
                  if (currentValue !== undefined && currentValue !== null) {
                    setTimeout(() => { 
                      if(this.validation && this.validation.conditions && this.validation.conditions.length > 0) 
                        this.validation.conditions[0].value = currentValue;
                    }, 50);
                  }
                }
              }
            },

            syncConditionState() {
              if (this.validation && this.validation.conditions && this.validation.conditions.length > 0) {
                this.applyCondition = true;
                this.updateActiveConditionFieldDef(this.validation.conditions[0].field_name);
              } else {
                this.applyCondition = false;
                this._activeConditionFieldDef = null;
              }
            },

            /** 
             * Open the Modal to Create a validation 
             * @param {stic_AwfField} field The field to which the validation belongs 
             */
            openCreate(dataBlock, field) {
              this.isEdit = false;
              this._open(dataBlock, field, null);
            },

            /** 
             * Open the Modal to Edit a validation 
             * @param {stic_AwfField} field The field to which the validation belongs 
             * @param {stic_AwfFieldValidation} validation The validation 
             */
            openEdit(dataBlock, field, validation) {
              this.isEdit = true;
              this._open(dataBlock, field, validation);
            },

            /** 
             * Open the Modal to edit or create a field validation 
             * @param {stic_AwfField} fiel The field 
             * @param {stic_AwfFieldValidation} validation The validation 
             */
            _open(dataBlock, field, validation) {
              this.dataBlock = dataBlock;
              this.field = field;
              this.validation = new stic_AwfFieldValidation(validation || {name:`${utils.newId('validation_')}` });
              this._activeConditionFieldDef = null;
              this._originalValidator = this.validation.validator;

              this.isOpen = true;
              this.syncConditionState();
            },

            /** 
             * Closes the editing mode of a field validation 
             */
            close() {
              this.isOpen = false;
            },

            /** 
             * Saves the changes of the edition (or creation) of a field validation 
             */
            saveChanges() {
              this.formConfig.addOrUpdateFieldValidation(this.field, this.validation);
              this.close();
            },
          });
        }

        // Store for the Legal Link Modal
        if (!Alpine.store('legalLinkModal')) {
          Alpine.store('legalLinkModal', {
            isOpen: false,
            linkText: '',
            linkUrl: '',
            targetField: null, 

            open(field) {
              this.targetField = field;
              this.linkText = '';
              this.linkUrl = '';
              this.isOpen = true;
            },

            close() {
              this.isOpen = false;
            },

            insert() {
              if (!this.linkText || !this.linkUrl || !this.targetField) return;
              
              const md = ` [${this.linkText}](${this.linkUrl})`;
              this.targetField.description = (this.targetField.description || '') + md;
              
              this.close();
            }
          });
        }
        
        // Store for the Relationship Creator management
        if (!Alpine.store('relCreator')) {
          Alpine.store('relCreator', {
            isOpen: false,           // Indicates if the relationship creator is open
            dataBlock: null,         // The field data block
            relationships: Alpine.store('dataBlockRelationships'), // Store with the general operations of Relations
            availableRels: [],
            get availableRelsForSelect() { return this.availableRels.map(r => ({ id: r.name, label: r.textExtended })); },
            selectedRelName: '',

            availableDataBlocks: [],
            relatedDataBlockId: null,

            newDataBlockText: '',
            get isNewDataBlock() { return this.relatedDataBlockId == -1; },

            get isValid() { return this.selectedRelName != '' && this.relatedDataBlockId != null && (!this.isNewDataBlock || this.newDataBlockText != ''); },

            
            get title() { return utils.translate('LBL_RELATIONSHIP_NEW'); },
            get subtitle() { return this.dataBlock?.text + ' - ' + this.dataBlock?.getTextDescription();},

            /** 
             * Open the relationship creation mode 
             * @param {stic_AwfDataBlock} dataBlock 
             */ 
            openCreate(dataBlock) {
              this.dataBlock = dataBlock;
              this.relationships.resetDataBlockRelationships(); // Force reload relationships
              this.availableRels = this.relationships.unusedDatablockRelationships(dataBlock.id);
              this.selectedRelName = '';
              this.availableDataBlocks = [];
              this.relatedDataBlockId = null;
              this.newDataBlockText = '';
              this.isOpen = true;
            },

            /** 
             * Closes the relationship creation mode 
             */
            close() {
              this.isOpen = false;
            },

            /** 
             * Saves the changes of the creation of a relationship 
             */
            saveChanges() {
              this.relationships.addDataBlockRelationship(this.dataBlock.id, this.selectedRelName, this.relatedDataBlockId, this.newDataBlockText);
              this.close();
            },

            init() {
              let selectedRelName_old = this.selectedRelName;
              let relatedDataBlockId_old = this.relatedDataBlockId;
              const relCreatorSelf = this;

              // In Stores, we do change observation with effect (low level, not bound to DOM element)
              // The effect is created outside the current component scope (deferred via setTimeout) so it
              // never gets disposed along with the component that happened to register the store.
              window.setTimeout(() => { Alpine.effect(() => {
                // Changes in selectedRelName
                if (relCreatorSelf.selectedRelName != selectedRelName_old && relCreatorSelf.dataBlock) {
                  relatedDataBlockId_old = null; // To force changes in relatedDataBlockId
                  relCreatorSelf.availableDataBlocks = relCreatorSelf.relationships.getAvailableDataBlocksForRelationship(relCreatorSelf.dataBlock.id, relCreatorSelf.selectedRelName);
                  relCreatorSelf.relatedDataBlockId = relCreatorSelf.availableDataBlocks[0]?.id ?? null; // null: no relationship selected yet
                }

                // Changes in relatedDataBlockId
                if (relCreatorSelf.relatedDataBlockId != relatedDataBlockId_old) {
                  if (relCreatorSelf.relatedDataBlockId == -1 && relCreatorSelf.dataBlock) {
                    relCreatorSelf.newDataBlockText = relCreatorSelf.relationships.suggestNewDestDataBlockText(relCreatorSelf.dataBlock.id, relCreatorSelf.selectedRelName);
                  } else {
                    relCreatorSelf.newDataBlockText = '';
                  }
                }

                // Update watched properties
                selectedRelName_old = relCreatorSelf.selectedRelName;
                relatedDataBlockId_old = relCreatorSelf.relatedDataBlockId;

                // Belt and braces: keep the Save button in sync from the store itself.
                // The x-bind:disabled directive effect has been observed to lose its reactivity
                // in long-lived sessions, leaving the button stuck even with a valid state.
                const saveBtn = document.querySelector('#dataBlockRelModalForm')?.closest('.custom-modal-content')?.querySelector('.custom-modal-footer button.btn-primary');
                if (saveBtn) saveBtn.disabled = !relCreatorSelf.isValid;
              }); }, 0);
            }
          });
        };
      },
    };
  }

  static generalDatablocksxData() {
    return {
      get formConfig() { return window.alpineComponent.formConfig; },
      get data_blocks() { return this.formConfig.data_blocks; },
      get orderedDataBlocks() { return this.formConfig.getOrderedDataBlocks(); },
      // Recursive group tree.
      get blockTree() { return this.formConfig.getVisualTree(); },

      // ===== Payment routing cardinality guards (by_type derivation) =====

      /**
       * A block (or a group containing a block with GATEWAY-type methods)
       * cannot become repeatable. Reverts the repeatability change on conflict. Called after
       * the max_instances blur.
       */
      routingAfterRepeatabilityChange(block) {
        if (!block) return;
        if (block.is_repeatable) {
          if (block.hasGatewayTypeMethods()) {
            block.max_instances = 1; // revert
            alert(utils.translate('LBL_PAYMENT_ROUTING_REPEATABLE'));
            return;
          }
          if (this.formConfig.hasPaymentRoutingDescendant(block)) {
            block.max_instances = 1; // revert
            alert(utils.translate('LBL_PAYMENT_ROUTING_DESCENDANT_ROUTING'));
            return;
          }
        }
        this.routingAfterCardinalityChange(block);
      },

      /**
       * After cardinality changes on routed blocks — reconcile (the derivation may
       * turn routing on/off) + non-blocking notice for effectively-optional routed blocks
       * without a fallback terminal in flow '0'.
       */
      routingAfterCardinalityChange(block) {
        if (!block) return;
        this.formConfig.reconcilePaymentActions(window.alpineComponent.bean.processing_mode);
        this.formConfig.enforcePaymentActionsOrdering();
      },

      // Mark a group when any descendant block is invalid.
      groupNodeHasErrors(node) {
        const blocks = this.data_blocks;
        const walk = (n) => !n.block.isValid(blocks) || (n.members || []).some(walk);
        return !!node && walk(node);
      },

      reloadGroupTitle(block) {
        if (!block) return;
        
        block.is_custom_group_title=false;
        block.refreshGroupTitle(this.data_blocks);
      },

      /**
       * Toggles the optional status (min_instances = 0 vs 1) of a DataBlock.
       */
      toggleOptional(block, isOptional, highlight = true) {
        if (!block) return;
        this.formConfig.setBlockOptional(block, isOptional);
        // Cardinality transitions on routed blocks
        this.routingAfterCardinalityChange(block);
        if (highlight) {
          this.highlightCard(block.id);
        } 
      },

      /**
       * Toggles the repeatable status (is_repeatable) of a DataBlock.
       */
      toggleRepeatable(block, isRepeatable, highlight = true) {
        if (!block) return;
        // Cross-lock — repeatability is forbidden when GATEWAY-type payment
        // methods are configured in the block or in any of its descendants
        if (isRepeatable) {
          if (block.hasGatewayTypeMethods()) {
            alert(utils.translate('LBL_PAYMENT_ROUTING_REPEATABLE'));
            return;
          }
          if (this.formConfig.hasPaymentRoutingDescendant(block)) {
            alert(utils.translate('LBL_PAYMENT_ROUTING_DESCENDANT_ROUTING'));
            return;
          }
        }
        this.formConfig.setBlockRepeatable(block, isRepeatable);
        if (highlight) {
          this.highlightCard(block.id);
        }
        this.routingAfterCardinalityChange(block);
      },

      deleteDataBlock(dataBlock) {
        if (!dataBlock) return;
        // Confirmation before permanently removing the data block
        if (!confirm(utils.translate('LBL_DATABLOCK_DELETE_CONFIRM'))) return;
        this.formConfig.deleteDataBlock(dataBlock);
              },

      getDataBlockText(dataBlockId) {
        let dataBlock = this.data_blocks.find(d => d.id == dataBlockId);
        if (!dataBlock) return '';
        return `${dataBlock.text} (${dataBlock.getModuleText()})`;
      },

      /**
       * Scrolls to the card and triggers the flash glow animation.
       */
      highlightCard(blockId) {
        this.$nextTick(() => {
          const element = document.getElementById('dataBlock_' + blockId);
          if (element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            element.classList.remove('awf-card-highlight');
            // Force DOM reflow to restart animation if triggered consecutively
            void element.offsetWidth;
            element.classList.add('awf-card-highlight');
            setTimeout(() => {
              element.classList.remove('awf-card-highlight');
            }, 1200);
          }
        });
      }
    };
  }

  static datablockxData(dataBlock) {
    return {
      dataBlock: dataBlock,
      isCollapsed: false,
      get formConfig() { return window.alpineComponent.formConfig; },

      toggleCollapse() {
        this.isCollapsed = !this.isCollapsed;
      },

      // ===== Payment routing is DERIVED from the configured payment
      // types — informational badge only, no user-facing switch =====

      /**
       * Badge info for the block header: gateway processing (routing active) vs classic
       * offline processing (no router).
       * @returns {?{label: string, tone: string}} null for non-PC blocks
       */
      routingBadge(block) {
        if (!block || block.module !== 'stic_Payment_Commitments' || !block.getPaymentMethodField()) return null;
        const platforms = block.getPlatformCoverage().map(entry => entry.platform.name);
        if (platforms.length > 0) {
          return { label: utils.translate('LBL_PAYMENT_ROUTING_BADGE_GATEWAY') + ': ' + platforms.join(', '), tone: 'bg-info text-dark' };
        }
        return { label: utils.translate('LBL_PAYMENT_ROUTING_BADGE_OFFLINE'), tone: 'bg-secondary text-white' };
      },

      init() {
        this.$watch('dataBlock.text', (newText, oldText) => {
          if (!this.dataBlock) return;
          if (newText == oldText) return;
          this.formConfig.updateDataBlockText(this.dataBlock, newText);
        });
      },
    };
  }

  static sortableListxData(initial_items, context = {}) {
    return {
      items: initial_items,
      context: context,
      sortKey: '',
      sortAsc: true,
      showInternalValues: false,
      page: 1,
      pageSize: 10,

      init() {
        this.$watch('searchText', () => { this.page = 1; });
      },

      moveUp(index) {
        if (index <= 0) return;

        const itemToMove = this.items[index];
        this.items.splice(index, 1);
        this.items.splice(index - 1, 0, itemToMove);
        // Manual reordering cancels any active column sort mark
        this.sortKey = '';
      },

      moveDown(index) {
        if (index >= this.items.length - 1) return;

        const itemToMove = this.items[index];
        this.items.splice(index, 1);
        this.items.splice(index + 1, 0, itemToMove);
        // Manual reordering cancels any active column sort mark
        this.sortKey = '';
      },

      getSortValue(item, key) {
        const val = item?.[key];
        if (key === 'is_visible') {
          // Unavailable payment methods always sort as hidden (display off), regardless of the saved is_visible value
          if (this.paymentOptionUnavailable(this.dataBlock, this.field, item)) {
            return 0;
          }
          return val ? 1 : 0;
        }
        if (key === 'score') {
          if (val === null || val === undefined || val === '') return null;
          const numericValue = Number(val);
          return Number.isFinite(numericValue) ? numericValue : null;
        }
        return (val ?? '').toString();
      },

      sortBy(key, asc = true) {
        if (!key || !Array.isArray(this.items)) return;
        this.sortKey = key;
        this.sortAsc = asc !== false;
        this.page = 1;
        this.items.sort((a, b) => {
          if (key === 'is_visible') {
            // Ascending means visible first for better UX
            return (this.getSortValue(b, key) - this.getSortValue(a, key)) * (this.sortAsc ? 1 : -1);
          }
          const dir = this.sortAsc ? 1 : -1;
          if (key === 'score') {
            const valueA = this.getSortValue(a, key);
            const valueB = this.getSortValue(b, key);
            if (valueA === null || valueB === null) {
              if (valueA === valueB) return 0;
              return valueA === null ? 1 : -1;
            }
            return (valueA - valueB) * dir;
          }
          return this.getSortValue(a, key).localeCompare(this.getSortValue(b, key), undefined, { sensitivity: 'base', numeric: true }) * dir;
        });
      },

      toggleSort(key) {
        if (this.sortKey === key) {
          this.sortBy(key, !this.sortAsc);
        } else {
          this.sortBy(key, true);
        }
      },

      getSortIconClass(key) {
        if (this.sortKey !== key) return 'suitepicon suitepicon-action-sorting-none';
        return this.sortAsc ? 'suitepicon suitepicon-action-sorting-descending' : 'suitepicon suitepicon-action-sorting-ascending';
      },

      searchText: '',

      get originalOptions() {
        if (typeof this.context?.getOriginalOptions !== 'function') return [];
        return this.context.getOriginalOptions() || [];
      },

      get hasOriginalList() {
        return this.originalOptions.length > 0;
      },

      reloadOriginalList() {
        const original = this.originalOptions;
        if (original.length === 0) return;
        const existing = new Set(this.items.map((o) => String(o.value)));
        original.forEach((op) => {
          if (existing.has(String(op.id))) return;
          this.items.push(new stic_AwfValueOption({
            value: op.id,
            is_visible: true,
            text_original: op.text,
            text: op.text,
          }));
        });
        const pageBefore = this.page;
        if (this.sortKey) this.sortBy(this.sortKey, this.sortAsc);
        this.goToPage(pageBefore);
      },

      removeNotInOriginalList() {
        const original = this.originalOptions;
        if (original.length === 0) return;
        const valid = new Set(original.map((op) => String(op.id)));
        for (let i = this.items.length - 1; i >= 0; i--) {
          if (!valid.has(String(this.items[i].value))) this.items.splice(i, 1);
        }
        this.goToPage(this.page);
      },

      isSel(option) {
        if (!option || typeof option !== 'object') return false;
        if (!Object.prototype.hasOwnProperty.call(option, '__sel')) {
          // Non-enumerable flag: survives re-renders/component re-inits and is
          // skipped by JSON.stringify when the form is saved. Created lazily on
          // first read (defineProperty itself does not trigger reactivity), so
          // later assignments go through the proxy setter and do trigger it.
          Object.defineProperty(option, '__sel', {
            value: false,
            enumerable: false,
            writable: true,
            configurable: true,
          });
        }
        return !!option.__sel;
      },

      setSel(option, value) {
        if (!option || typeof option !== 'object') return;
        this.isSel(option);
        option.__sel = !!value;
      },

      toggleSelect(option) {
        this.setSel(option, !this.isSel(option));
      },

      selectPage() {
        this.pagedItems.forEach((row) => this.setSel(row.option, true));
      },

      deselectPage() {
        this.pagedItems.forEach((row) => this.setSel(row.option, false));
      },

      selectAllFiltered() {
        this.filteredItems.forEach((row) => this.setSel(row.option, true));
      },

      selectInverted() {
        this.filteredItems.forEach((row) => this.setSel(row.option, !this.isSel(row.option)));
      },

      clearSelection() {
        if (Array.isArray(this.items)) this.items.forEach((o) => this.setSel(o, false));
      },

      get pageAllSelected() {
        return this.pagedItems.length > 0 && this.pagedItems.every((row) => this.isSel(row.option));
      },

      get pageSomeSelected() {
        return this.pagedItems.some((row) => this.isSel(row.option));
      },

      get selectedCount() {
        return this.items.filter((o) => this.isSel(o)).length;
      },

      massSetVisible(visible) {
        this.items.forEach((o) => { if (this.isSel(o)) o.is_visible = visible; });
      },

      massDelete() {
        for (let i = this.items.length - 1; i >= 0; i--) {
          if (this.isSel(this.items[i])) this.items.splice(i, 1);
        }
        this.goToPage(this.page);
      },

      searchFields(element) {
        // Only search over visible columns: internal value is included
        // only when the internal values column is shown
        const fields = [element?.text, element?.text_original];
        if (this.showInternalValues) {
          fields.push(element?.value);
        }
        return fields;
      },

      normalizeSearchText(text) {
        // Lowercase + accent-insensitive (ex: "telefon" matches "telèfon")
        return (text ?? '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      },

      matchesSearch(element) {
        const q = this.normalizeSearchText((this.searchText || '').trim());
        if (q === '') return true;
        return this.searchFields(element).some((v) => this.normalizeSearchText(v).includes(q));
      },

      clearSearch() {
        this.searchText = '';
      },

      get filteredCount() {
        if (!Array.isArray(this.items)) return 0;
        const q = this.normalizeSearchText((this.searchText || '').trim());
        if (q === '') return this.items.length;
        return this.items.filter((o) => this.searchFields(o).some((v) => this.normalizeSearchText(v).includes(q))).length;
      },

      get filteredItems() {
        // Matching rows with their real index, so paged actions still
        // operate on the full array
        if (!Array.isArray(this.items)) return [];
        const out = [];
        this.items.forEach((o, realIndex) => {
          if (this.matchesSearch(o)) out.push({ option: o, realIndex: realIndex });
        });
        return out;
      },

      get totalPages() {
        const per = this.pageSize > 0 ? this.pageSize : this.filteredItems.length;
        return Math.max(1, Math.ceil(this.filteredItems.length / Math.max(1, per)));
      },

      get pagedItems() {
        const per = this.pageSize > 0 ? this.pageSize : this.filteredItems.length || 1;
        return this.filteredItems.slice((this.currentPage - 1) * per, this.currentPage * per);
      },

      get currentPage() {
        return Math.min(Math.max(1, this.page), this.totalPages);
      },

      get pageStart() {
        if (this.filteredItems.length === 0) return 0;
        const per = this.pageSize > 0 ? this.pageSize : this.filteredItems.length || 1;
        return (this.currentPage - 1) * per + 1;
      },

      get pageEnd() {
        const per = this.pageSize > 0 ? this.pageSize : this.filteredItems.length || 1;
        return Math.min(this.currentPage * per, this.filteredItems.length);
      },

      get pageInfoText() {
        return utils.translate('LBL_FIELD_VALUE_OPTIONS_PAGE_INFO')
          .replace('{from}', this.pageStart)
          .replace('{to}', this.pageEnd)
          .replace('{total}', this.filteredItems.length);
      },

      goToPage(p) {
        this.page = Math.min(Math.max(1, p || 1), this.totalPages);
      },

      setPageSize(n) {
        this.pageSize = parseInt(n, 10) || 0;
        this.page = 1;
      },

      escapeHtml(text) {
        return (text ?? '').toString().replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      },

      highlightSearch(text) {
        const safe = this.escapeHtml(text);
        const q = (this.searchText || '').trim();
        if (q === '') return safe;
        // Accent-insensitive pattern: each base letter also matches its accented variants
        const accentMap = { a: 'aàáâãäå', e: 'eèéêë', i: 'iìíîï', o: 'oòóôõö', u: 'uùúûü', n: 'nñ', c: 'cç', y: 'yýÿ' };
        let pattern = '';
        for (const ch of q) {
          const lower = ch.toLowerCase();
          if (accentMap[lower]) {
            const variants = accentMap[lower];
            pattern += `[${variants}${variants.toUpperCase()}]`;
          } else if ('.*+?^${}()|[]\\'.includes(ch)) {
            pattern += '\\' + ch;
          } else {
            pattern += ch;
          }
        }
        try {
          return safe.replace(new RegExp(`(${pattern})`, 'gi'), '<mark>$1</mark>');
        } catch (e) {
          return safe;
        }
      },
    };
  }

  static addDataBlockModulexData() {
    return {
      creatingDataBlock: false,          // Modal CRM
      creatingUnlinkedDataBlock: false,  // Modal Unlinked

      newDataBlock: {module:'', text:''},
      newUnlinkedDataBlock: {text:''},

      get formConfig() { return window.alpineComponent.formConfig; },
      get data_blocks() { return this.formConfig.data_blocks; },

      get availableModulesForSelect() {
        if (typeof STIC === 'undefined' || !STIC.enabledModules) return [];
        return Object.entries(STIC.enabledModules).map(([key, value]) => ({ id: key, label: value.text }));
      },
      get canSaveNewBlock() { 
        const moduleOk = this.newDataBlock.module && String(this.newDataBlock.module).trim() !== '';
        const textOk = this.newDataBlock.text && String(this.newDataBlock.text).trim() !== '';
        return moduleOk && textOk;
      },
      get isValidUnlinked() { 
        return this.newUnlinkedDataBlock.text.trim() != '';
      },

      init() {
        this.$watch('newDataBlock.module', (value) => {
          if (value) {
            this.newDataBlock.text = this.formConfig.suggestDataBlockText(value);
          }
        });
      },

      handleAddDatablockModule() {
        const dataBlock = this.formConfig.addDataBlockModule(this.newDataBlock.module, true, this.newDataBlock.text);

        // Reconcile the router after adding the block — it is created
        // automatically when the block configures GATEWAY-type payment methods (sync form)
        this.formConfig.reconcilePaymentActions(window.alpineComponent.bean.processing_mode);

        this.creatingDataBlock = false;
        this.newDataBlock = {module:'', text:''};
                this.$nextTick(() => {
          const element = document.getElementById('dataBlock_' + dataBlock.id); 
          if(element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        });
      },
      handleAddUnlinkedDatablock() {
        const dataBlock = this.formConfig.addUnlinkedDataBlock(this.newUnlinkedDataBlock.text);
        this.creatingUnlinkedDataBlock = false;
        this.newUnlinkedDataBlock = {text:''};
        this.$nextTick(() => {
          const element = document.getElementById('dataBlock_' + dataBlock.id); 
          if(element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        });
      },
      handleAddDocumentDatablock() {
        const text = this.formConfig.suggestDataBlockText('Documents');
        const dataBlock = this.formConfig.addDataBlockModule('Documents', true, text);
                this.$nextTick(() => {
          const element = document.getElementById('dataBlock_' + dataBlock.id); 
          if(element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        });
      },
    };
  }
 
  static editionFieldxData(fieldStore) {
    return {
      store: fieldStore,

      get formConfig() { return window.alpineComponent.formConfig; },
      get dataBlock() { return this.store?.dataBlock; },
      get field() { return this.store?.field; },
      get isEdit() { return this.store?.isEdit; },

      configValueOptions: false,
      showAllFields: false,

      get availableFields() {
        if (this.isEdit) {
          return [this.dataBlock?.getModuleInformation()?.fields[this.field.name]];
        }
        return this.showAllFields ? this.dataBlock?.getAvailableFieldsInformation() : this.dataBlock?.getAvailableFieldsInformation().filter(f => f.inViews) ?? [];
      },
      get availableFieldsForSelect() {
        return this.availableFields.map(field => ({ id: field.name, label: field.text }));
      },

      get selectedFieldInfo() { 
        if (!this.field || this.field.type_field  == 'unlinked') return null;
        return this.availableFields.find(f => f.name == this.field?.name); 
      },

      optionValuesRelated: '',
      get optionValuesListName() {
        let listName = utils.getFieldOptions(this.selectedFieldInfo, true);
        if (listName != '') {
          let lastDot = listName.lastIndexOf('.');
          if (lastDot != -1) {
            return listName.substring(lastDot + 1);
          }
        };
        if (this.optionValuesRelated != ''){
          let relatedModuleText = utils.getModuleInformation(this.relatedModule)?.text;
          if(!relatedModuleText && this.selectedFieldInfo?.module) {
            relatedModuleText = SUGAR.language.languages.app_list_strings.moduleList[this.selectedFieldInfo.module] ?? this.selectedFieldInfo.module;
          }
          listName = `${relatedModuleText} (${this.optionValuesRelated.split('|').length})`;
        }
        if (listName == '' && this.field && this.field.value_options.length > 0) {
          listName = this.field.value_options.filter(v => v.is_visible).map(v => v.text).join(', ');
        }
        return listName;
      },

      get relatedModule() {
        if (this.field && this.field.type == 'relate') {
          const relOrLink = this.selectedFieldInfo?.options || this.selectedFieldInfo?.link_name;
          return this.formConfig.getRelationshipModule(this.dataBlock.id, relOrLink)
                 || this.selectedFieldInfo?.module || '';
        }
        return '';
      },

      get availableValueTypes() { return this.field?.getAvailableValueTypes() ?? [{id:'',text:''}]; },
      get availableTypesInForm() { return this.field?.getAvailableTypesInForm() ?? [{id:'',text:''}]; },
      get availableSubtypesInForm() { return this.field?.getAvailableSubtypesInForm() ?? [{id:'',text:''}]; },

      get isDate() {return this.field?.type == 'date' || this.field?.type == 'datetime' || this.field?.type == 'datetimecombo'; },

      get isInFormSelectableValues() { return this.field && this.field.type_field != 'fixed' && this.field.type_in_form != 'hidden' && 
                                              this.field.acceptValueOptions() && this.field.type != "relate"},
      get isInFormSelectableRelation() { return this.field && this.field.type_field != 'fixed' && this.field.type_in_form != 'hidden' && 
                                                this.field.acceptValueOptions() && this.field.type == "relate" },

      get isFixedValue() { return this.field && this.field.type_field == 'fixed' && this.field.value_type == 'fixed'; },
      get isFixedValueOfEnum() { return this.isFixedValue && this.field.value_options.length > 0; },
      get isFixedValueOfRelated() { return this.isFixedValue && this.field.type == 'relate'},
      get isFixedValueOfDate() { return this.isFixedValue && this.isDate; },
      get isFixedValueOfDefault() { return this.isFixedValue && !this.isFixedValueOfEnum && !this.isFixedValueOfRelated && !this.isFixedValueOfDate },
      showRelativeDateSelector: false,
      relativeDateSelected: 'custom',
      get availableRelativeDates() { return utils.getList("stic_awf_forms_date_relative_list"); },
        

      get isValid() { return this.field?.isValid() == true; },

      init() {
        this.$watch('field.name', (newName, oldName) => {
          this.configValueOptions = false;
          this.showRelativeDateSelector = false;

          if (!this.field) return;
          
          // Sync Automatic validators for current field
          this.field.syncAutomaticValidators();

          if (this.isEdit) {
            if (this.isFixedValueOfDate) {
              // Relative dates are stored as free text (spaces instead of underscores), so
              // the value must be normalized before comparing it with the list ids
              const value = (this.field.value ?? '').trim();
              const isStoredRelative = this.availableRelativeDates.find(v => v.id == value.replaceAll(' ', '_')) != undefined;
              // Enable the selector for predefined relative dates and also for custom ones
              // (non-empty text that is not a specific date)
              if (isStoredRelative || (value != '' && !/^\d{4}-\d{2}-\d{2}$/.test(value))) {
                this.showRelativeDateSelector = true;
                if (!isStoredRelative) {
                  // Restore the custom value after the relative date watchers settle,
                  // because selecting "Custom" clears the value to allow typing a new one
                  this.$nextTick(() => {
                    if (this.isFixedValueOfDate) {
                      this.field.value = value;
                    }
                  });
                }
              }
            }
            return;
          }
          if (newName != oldName) {
            if (this.field.type_field == 'unlinked') {
              this.dataBlock.fixFieldName(this.field);
              return;
            }
            this.field.updateWithFieldInformation(this.selectedFieldInfo);
            this.field.clearDeletedAutomaticValidations();
            this.field.syncAutomaticValidators();
            if (this.field.type_field == 'fixed' || this.isInFormSelectableValues) {
              this.field.setValueOptions(utils.getFieldOptions(this.selectedFieldInfo));
            } else {
              this.field.setValueOptions();
            }
            this.configValueOptions = false;
            this.optionValuesRelated = '';
          }
        });
        this.$watch('field.text_original', (newText, oldText) => {
          if (!this.field) return;
          if (this.field.type_field == 'unlinked' && this.field.type_in_form !== 'file') {
            let newName = stic_AwfConfiguration.cleanName(newText);
            if (newName != this.field.name) {
              this.field.name = this.dataBlock.suggestFieldName(newName);
            }
            this.field.label = utils.toFieldLabelText(newText);
          }
        });
        this.$watch('availableFields', (newArray) => {
          if (!this.field) return;
          if (this.isEdit) return;
          this.field.name = newArray[0]?.name ?? '';
        });
        this.$watch('availableValueTypes', (newArray) => {
          if (!this.field) return;
          if (this.isEdit) {
            // Force reactive
            const currentValue = this.field.value_type; 
            setTimeout(() => {
              this.field.value_type = ''; 
              this.field.value_type = currentValue;
            }, 50);            
          } else {
            this.field.value_type = newArray[0]?.id ?? '';
          }
        });
        this.$watch('availableTypesInForm', (newArray) => {
          if (!this.field) return;
          if (this.isEdit) {
            // Force reactive
            const currentValue = this.field.type_in_form; 
            setTimeout(() => {
              this.field.type_in_form = ''; 
              this.field.type_in_form = currentValue;
            }, 50);
          } else {
            this.field.type_in_form = newArray[0]?.id ?? '';
          }
        });
        this.$watch('availableSubtypesInForm', (newArray) => {
          if (!this.field) return;
          if (this.isEdit) { 
            const currentValue = this.field.subtype_in_form;
            const isValid = newArray.some(s => s.id === currentValue);
            if (isValid) {
              // Force reactive if current subtype is valid for current type
              setTimeout(() => {
                this.field.subtype_in_form = ''; 
                this.field.subtype_in_form = currentValue;
              }, 50);
              return;
            }
          } 
          // Set default value for subtype_in_form
          this.field.subtype_in_form = newArray[0]?.id ?? '';
        });
        this.$watch('field.value_type', (newType, oldType) => {
          if (!this.field) return;
          if (this.isEdit) return;
          if (this.isFixedValue) {
            this.field.value = '';
            this.field.value_text = '';
          }
        });
        this.$watch('field.subtype_in_form', (newType, oldType) => {
          if (!this.field) return;
          // Adjust field.type based on subtype_in_form when type_field is 'unlinked'
          if (this.field.type_field == 'unlinked') {
            if (newType == 'select_checkbox' || newType == 'select_switch') {
              this.field.type = 'bool'; 
            } else if (newType == 'date') {
              this.field.type = 'date';
            } else if (newType == 'number') {
              this.field.type = 'float';
            } else if (newType == 'file_upload') {
              this.field.type = 'file';
            } else {
              this.field.type = 'varchar';
            }
          }
          // Sync Automatic validators for current subtype
          this.field.syncAutomaticValidators();

          if (!this.isEdit) {
            this.field.setValueOptions(utils.getFieldOptions(this.selectedFieldInfo));
          }
          if (this.field.type_field == 'unlinked' || this.field.isSelectCustomOptions()) {
            this.configValueOptions = this.isInFormSelectableValues;
          } else if (!this.isInFormSelectableValues) {
            this.configValueOptions = false;
          }
        });
        this.$watch('field.value_options', (newArray) => {
          if (!this.field) return;
          if (this.isEdit) { 
            // Force reactive
            const currentValue = this.field.value; 
            setTimeout(() => {
              this.field.value = ''; 
              this.field.value = currentValue;
            }, 50);
            // Set aux OptionValuesRelated var
            if (this.field.type == 'relate') {
              this.optionValuesRelated = this.field.value_options.map(o => o.value).join("|");
            }
          } else {
            if (this.field.type_field == 'fixed' && newArray.length > 0) {
              this.field.value = newArray[0]?.value ?? '';
            }
          }
        });
        this.$watch('showRelativeDateSelector', (newValue, oldValue) => {
          if (!this.field) return;
          if (newValue == true) {
            // Relative dates are stored as free text (spaces instead of underscores), so
            // the value must be normalized before comparing it with the list ids
            const value = (this.field.value ?? '').trim();
            const storedOption = this.availableRelativeDates.find(v => v.id == value.replaceAll(' ', '_'));
            if (storedOption != undefined) {
              // Restore the stored predefined relative option
              this.relativeDateSelected = storedOption.id;
            } else if (/^\d{4}-\d{2}-\d{2}$/.test(value) || value == '') {
              // No relative value stored yet (empty value or a specific date): use the default predefined option
              this.field.value = 'today';
              this.relativeDateSelected = 'today';
            } else {
              // The stored value is a custom relative date: keep it and select "Custom"
              this.relativeDateSelected = 'custom';
            }
            // Force the DOM selected state to match the model in every case.
            const select = document.getElementById('modalField_RelativeDateSelector');
            if (select && select.value !== this.relativeDateSelected) {
              Array.from(select.options).forEach(option => {
                option.selected = (option.value == this.relativeDateSelected);
              });
            }
          }
          if (newValue !== true) {
            this.field.value = '';
          }
        });
        this.$watch('relativeDateSelected', (newValue, oldValue) => {
          if (!this.field) return;
          if (!this.isFixedValueOfDate) return;
          if (newValue == 'custom') {
            this.field.value = '';
          } else {
            this.field.value = newValue.replaceAll('_', ' ');
          }
        });
        this.$watch('field.value', (newValue, oldValue) => {
          if (!this.field) return;
          if (this.isFixedValueOfEnum) {
            this.field.value_text = this.field.value_options.find(v => v.value == newValue)?.text;
          } else if (this.isFixedValueOfDate) {
            if (this.showRelativeDateSelector) {
              this.field.value_text = this.availableRelativeDates.find(v => v.id == newValue.replaceAll(' ', '_'))?.text ?? '';
              if (this.field.value_text == '') {
                this.relativeDateSelected = 'custom';
                this.field.value_text = newValue;
              }

            } else {
              // When the value can not be parsed as a date (e.g. custom relative dates)
              // keep the raw value as text instead of an "Invalid Date" string
              const parsedDate = new Date(newValue);
              this.field.value_text = isNaN(parsedDate.getTime()) ? (newValue ?? '') : parsedDate.toLocaleDateString();
            }
          } else if (this.isFixedValueOfDefault) {
            this.field.value_text = this.field.value;
          }
        });
        this.$watch('optionValuesRelated', (newRelateds, oldRelateds) => {
          if (!this.field) return;
          let arrIds = newRelateds.split('|');
          let destModule = this.relatedModule;
          if (this.field.type == 'relate') {
            this.field.setValueOptions(utils.getRecordsTextById(destModule, arrIds));
          }
        });
      },

      convertFieldToType(type) {
        if (!this.field) return;
        if (type == this.field.type_field) return;
        if (type == 'form' || type == 'fixed') {
          this.field.updateWithFieldInformation(this.selectedFieldInfo, type);
          this.store.needDeleteOld = true;
          this.configValueOptions = false;
        }
      },

      openPopUp(idBase, single=true, popupMode='replace') {
        let mode = 'single';
        if (single!=true) {
          mode = 'MultiSelect';
        }
        window.__awfPopupAppend = (popupMode === 'add');
        let destModule = this.relatedModule;
        let objMap = {'id':`${idBase}_id`, 'name':`${idBase}_name`};
        open_popup(destModule, 600, 400, '', true, false,
                    {
                      'passthru_data': objMap,
                      'field_to_name_array': objMap,
                      'call_back_function': 'handle_open_popup'
                    }, mode, true);
      },
    };
  }

  static editionValidationFieldxData(validationStore) {
    return {
      store: validationStore,

      get formConfig() { return window.alpineComponent.formConfig; },

      applyCondition: false,
      _activeDef: null,

      get validation() { return this.store?.validation; },
      get field() { return this.store?.field; },
      get dataBlock() { return this.store?.dataBlock; },
      get fieldName() { return this.dataBlock?.getFieldInputName(this.field); },
      get isEdit() { return this.store?.isEdit; },
      get isValid() { return this.validation?.isValid() == true; },

      get availableFieldsInForm() { return this.formConfig?.getAllFieldsInForm(this.fieldName) ?? []; },
      get availableFieldsInFormForSelect() { return this.availableFieldsInForm.map(field => ({ id: field.name, label: field.text })); },

      get availableValidators() {
        if (!this.field) return [];

        // Get the action type of the field (ex: a 'int' field in CRM returns 'integer')
        const fieldType = this.field.getTypeInActions(); 

        // Filter the actions of the server
        return utils.getDefinedActions().filter(a => 
            a.type === 'Validator' &&
            (
                a.supportedDataTypes.length === 0 ||     // If it is empty, it means it supports all types
                a.supportedDataTypes.includes(fieldType) // or if it includes the field type
            )
        );
      },
      get availableValidatorsForSelect() { return this.availableValidators.map(a => ({ id: a.name, label: a.title })); },

      get selectedValidatorDefinition() {
        if (!this.validation || !this.validation.validator) return null;
        return utils.getDefinedAction(this.validation.validator);
      },
    };
  }

  static fieldsSummaryxData(dataBlock) {
    return {
      dataBlock: dataBlock,

      fieldTabSelected: 'form',

      get formConfig() { return window.alpineComponent.formConfig; },
      get data_blocks() { return this.formConfig.data_blocks; },

      canMoveUpField(index) {
        return this.dataBlock.fields.slice(0, index).some(f => f.isFieldInForm());
      },

      canMoveDownField(index) {
        return this.dataBlock.fields.slice(index + 1).some(f => f.isFieldInForm());
      },

      moveUpField(index) {
        const fields = this.dataBlock.fields;
        let target = index - 1;
        while (target >= 0 && !fields[target].isFieldInForm()) target--;
        if (target < 0) return;
        const [field] = fields.splice(index, 1);
        fields.splice(target, 0, field);
      },

      moveDownField(index) {
        const fields = this.dataBlock.fields;
        let target = index + 1;
        while (target < fields.length && !fields[target].isFieldInForm()) target++;
        if (target >= fields.length) return;
        const [field] = fields.splice(index, 1);
        fields.splice(target, 0, field);
      },

      get summaryDescription() {
        switch(this.fieldTabSelected) {
          case 'form':
            return utils.translate('LBL_FIELDS_FORM_TAB_DESC');
          case 'fixed':
            return utils.translate('LBL_FIELDS_FIXED_TAB_DESC');
        }
        return '';
      },

      canShowField(field) {
        switch(this.fieldTabSelected) {
          case 'form':
            return field.isFieldInForm();
          case 'fixed':
            return !field.isFieldInForm();
        }
        return true;
      },

      duplicateField(field) {
        if (!field) return;

        const index = this.dataBlock.fields.findIndex(f => f.name === field.name);
        if (index === -1) return;

        const clonedData = JSON.parse(JSON.stringify(field));

        const newField = new stic_AwfField(clonedData);
        this.dataBlock.fields.splice(index + 1, 0, newField);
        this.dataBlock.fixFieldName(newField);
      },

      canShowFieldColumn(column) {
        if (column == 'label' || column == 'type_in_form' || column == 'subtype_in_form' || 
            column == 'value_options' || column == 'required_in_form') {
          return this.fieldTabSelected != 'fixed';
        } 
        if (column == 'type_field') {
          return this.fieldTabSelected != 'form' && this.dataBlock.module;
        } 
        if (column == 'value' || column == 'value_text') {
          return this.fieldTabSelected != 'form';
        } 
        if (column == 'value_type') {
          return this.fieldTabSelected == 'fixed';
        }
        return true;
      },

      getfieldText(field) {
        if (!field) return '';
        if (!field.isFieldInForm()) return '';

        if (field.type_field == 'unlinked') {
          return `<i>[${field.text_original}]</i>`;
        }
        return field.text_original;
      },

      getfieldValueText(field) {
        if (!field) return '';
        if (field.value_type == 'dataBlock') {
          return this.data_blocks.find(d => d.id == field.value)?.text;
        }
        return field.value_text;
      },

      getValidationsTooltip(field) {
        if (!field || !field.validations || field.validations.length == 0) return '';

        let tooltip = utils.translateForFieldLabel('LBL_FIELD_ACTIVE_VALIDATIONS') + "\n";
        const lines = field.validations.map(val => {
            const def = utils.getDefinedAction(val.validator);
            const name = def ? def.title : val.validator;
            return `- ${name}`;
        });

        return tooltip + lines.join('\n');
      },
    }
  }

  static duplicateFieldsxData(dataBlock, index) {
    return {
      dataBlock: dataBlock,
      duplicateDef: dataBlock.duplicate_detections[index],

      opened: false, 

      get selectedFieldsText() {
        return this.duplicateDef.fields.length > 0 
               ? this.duplicateDef.fields.map(d => this.dataBlock.fields.find(f => f.name == d)?.text_original).join(', ')
               : utils.translate('LBL_DUPLICATE_FIELDS_SEL_FIELDS');
      },

      get fieldsToDuplicate() {
        return this.dataBlock.fields.filter(f => f.type_field!='unlinked' && f.type!='relate');
      },

    }
  }
}

/**
 * Alpine component for the Step 3 of the Wizard: Action Flows and Validations configuration
 */
class WizardStep3 {
  static mainStep3xData() {
    return {
      get bean() { return window.alpineComponent.bean; },
      get formConfig() { return window.alpineComponent.formConfig; },
      get data_blocks() { return this.formConfig.data_blocks; },
      get flows() { return this.formConfig.flows; },

      flowTabSelected: 0,
      // The "Form" tab is virtual: it lists the UI actions stored in the
      // main flow, so all the data operations keep targeting flows['0']
      get flow() {
        if (this.flowTabSelected === 'ui') return this.flows.find(f => f.id == '0');
        return this.flows.find(f => f.id == this.flowTabSelected);
      },

      // The "Form" tab lists only the UI actions of the main flow; the flow tabs never show them
      get actions() {
        const list = this.flow?.actions ?? [];
        if (this.flowTabSelected === 'ui') return list.filter(a => this.isUiAction(a));
        return list.filter(a => !this.isUiAction(a));
      },

      /**
       * Indicates whether the action is a form action (UI type): it runs
       * entirely in the browser and has no server-side execution.
       * @param {stic_AwfAction} action The action
       * @returns {boolean}
       */
      isUiAction(action) {
        return utils.getDefinedAction(action.name)?.type === 'UI';
      },

      /**
       * Returns the group metadata for an action, or null if the action does not
       * target a block that belongs to a group (repeatable OR optional OR simple with children).
       * Always computed LIVE from the current data-block structure so it reflects
       * the latest group configuration. Inspects ALL parameters and conditions — not just
       * `data_block_id` — so custom actions are correctly detected.
       * @param {stic_AwfAction} action
       * @returns {object|null} { rootBlockId, groupTitle, isRoot } or null
       */
      getActionRepeatGroup(action) {
        if (!action || !this.formConfig) return null;
        return this.formConfig.getActionGroupBinding(action);
      },

      selectedCategory: '', 
      selectedActionDefName: '', 

      /**
       * Indicates whether a terminal action can be added to the flow
       * Several terminal actions are allowed when they have an execution condition
       * @param {stic_AwfFlow} flow 
       * @returns 
       */
      canAddTerminalAction(flow) {
        if (!flow) return false;

        // If it is a deferred sub-flow (ex: 'awfa123_ok'), check the parent context (deferred action)
        if (flow.id !== '0' && flow.id !== '-1' && flow.id !== '1') {
          for (const f of this.flows) {
            const parentAction = f.actions.find(a => a.flow_success_id == flow.id || a.flow_error_id == flow.id);
            if (parentAction) {
              // Check reumptionContext from the deferred action
              const parentDef = utils.getDefinedActions().find(d => d.name == parentAction.name);
              if (parentDef && parentDef.resumptionContext !== 'original_user') {
                // The payment actions' _ok/_err sub-flows support front-channel
                // terminals (ReturnHandler renders them when the user returns from the gateway)
                if (this.formConfig.isPaymentActionName(parentAction.name)) {
                  return true;
                }
                return false;
              }
              break;
            }
          }
        }
        return true;
      },

      init() {
        this.flowTabSelected = this.bean.processing_mode == 'async' ? 1 : 0;

        // Regenerate automatic actions when entering Step 3 to reflect current data block relationships
        if (window.alpineComponent && !window.alpineComponent.isReadOnly) {
          window.alpineComponent.formConfig.regenerateAutomaticActions();
        }

        // Store for the Action Editor management
        if (!Alpine.store('actionEditor')) {
          Alpine.store('actionEditor', {
            isOpen: false,             // Indicates if the action editor is open
            isEdit: false,             // Indicates if it is edit mode (false: creation mode)
            flow: null,                // The action flow
            original_id: '',           // Original action ID

            // Working objects
            action: null,              // Copy of the action data
            definition: null,          // Definition of the action

            // UI state
            currentStep: 1,            // 1: Selection, 2: Configuration

            // Lists and filters
            allDefinitions: [],        // All available action definitions
            isTerminalFilter: false,   // Filter for terminal actions when creating
            uiTab: false,              // When true, the editor was opened from the "Form" tab
            selectedCategory: '',      // To save the selected category
            selectedActionDefName: '', // To save the selected action in creation mode

            // Condition
            applyCondition: false,
            _activeConditionFieldDef: null,

            get formConfig() { return window.alpineComponent.formConfig; },
            get data_blocks() { return this.formConfig.data_blocks; },

            get availableFieldsInForm() { return this.formConfig?.getAllFieldsInForm() ?? []; },
            get availableFieldsInFormForSelect() { return this.availableFieldsInForm.map(field => ({ id: field.name, label: field.text })); },

            get activeConditionFieldDef() { return this._activeConditionFieldDef; },
            get activeConditionFieldAvailableValueOptions() {return this.activeConditionFieldDef.value_options.filter(o => o.is_visible)},
            get activeConditionFieldAvailableValueOptionsForSelect() {
              return this.activeConditionFieldAvailableValueOptions.map(option => ({ id: option.value, label: option.text }));
            },

            get isBooleanCondition() {
              const def = this.activeConditionFieldDef;
              if (!def) return false;
              return def.type === 'bool' || def.type === 'checkbox' || 
                     def.subtype_in_form === 'select_checkbox' || def.subtype_in_form === 'select_switch';
            },
            get conditionInputType() {
              const def = this._activeConditionFieldDef;
              if (!def) return 'text';
              if (def.type_in_form === 'number') return 'number';
              if (def.type_in_form === 'date') {
                if (def.subtype_in_form === 'date_time') return 'time';
                if (def.subtype_in_form === 'date_datetime') return 'datetime-local';
                return 'date';
              }
              return 'text';
            },

            _reloadDefinitions() {
              const formType = window.alpineComponent?.bean?.form_type || '';
              this.allDefinitions = utils.getDefinedActions()
                .filter(a => a.isUserSelectable && a.isActive && (a.type == 'Hook' || a.type == 'Deferred' || a.type == 'UI'))
                .filter(a => !formType || !a.supportedFormTypes || a.supportedFormTypes.length === 0 ||
                             a.supportedFormTypes.includes(formType));
            },

            init() {
              this._reloadDefinitions();
            },

            updateApplyCondition(value) {
              if (value === true && this.action) {
                if (!this.action.conditions || this.action.conditions.length === 0) {
                  this.action.conditions = [new stic_AwfCondition()];
                }
              } else if (value === false && this.action) {
                if (this.action.conditions && this.action.conditions.length > 0) {
                  this.action.conditions = [];
                  this._activeConditionFieldDef = null;
                }
              }
            },

            get isNewAction() { return this.original_id === ''; },
            get title() {
              if (!this.action) return '';

              if (this.isNewAction) {
                if (this.action.is_terminal) {
                  return utils.translate('LBL_ACTION_TERMINAL_NEW');
                }
                return utils.translate('LBL_ACTION_NEW');
              } else {
                return utils.translate('LBL_ACTION_TERMINAL') + ' » ' + this.action.text;
              }
            },

            get parentResumptionContext() {
              if (!this.flow) return 'original_user';
              if (this.flow.id === '0' || this.flow.id === '-1' || this.flow.id === '1') return 'original_user';
              
              for (const f of this.formConfig.flows) {
                const parentAction = f.actions.find(a => a.flow_success_id == this.flow.id || a.flow_error_id == this.flow.id);
                if (parentAction) {
                  const parentDef = utils.getDefinedActions().find(d => d.name == parentAction.name);
                  return parentDef ? parentDef.resumptionContext : 'original_user';
                }
              }
              return 'original_user';
            },

            get validDefinitionsForCurrentFlow() {
              const parentCtx = this.parentResumptionContext;
              
              return this.allDefinitions.filter(d => {
                // Form actions (UI) are only offered when the editor was opened
                // from the "Form" tab: every other flow lists only server-side actions
                if (this.uiTab ? d.type !== 'UI' : d.type === 'UI') {
                  return false;
                }

                const isTerminalForUser = d.isTerminal;

                // Add Terminal button
                if (isTerminalForUser !== this.isTerminalFilter) {
                  return false;
                }

                // Parent context restrictions
                if (parentCtx === 'server_webhook' || parentCtx === 'third_party_human') {
                  if (d.isTerminal) return false;
                  // Do not allow deferred actions that need the original user's browser 
                  if (d.type === 'Deferred' && d.resumptionContext === 'original_user') {
                    return false;
                  }
                }
                
                return true;
              });
            },

            /** 
             * Returns the categories available according to the valid actions 
             * @returns {Array} List of available categories 
             */
            get availableCategories() {
              const validActions = this.validDefinitionsForCurrentFlow;
              const uniqueCatIds = [...new Set(validActions.map(a => a.category))];
              return stic_AwfAction.category_in_formList().filter(c => uniqueCatIds.includes(c.id));
            },

            /** 
             * Returns filtered actions according to category and if they are terminal 
             * @returns {Array} List of filtered action definitions 
             */
            get filteredActions() {
                if (!this.selectedCategory) return [];
                return this.validDefinitionsForCurrentFlow.filter(d => d.category == this.selectedCategory);
            },

            get isValid() {
              if (!this.action) return false;
              if (!this.action.isValid()) return false;
              // Architectural rule (deferred flows): a TERMINAL action (exactly
              // one HTTP redirect per submission) can NEVER be bound to a
              // repeatable/optional loop block — it must act on the whole
              // submission (parent level / main flow). Non-terminal deferred
              // actions (async emails, tickets) MAY run per instance.
              // Payment actions are allowed on EFFECTIVELY
              // OPTIONAL (0..1) blocks (the runtime resolves them natively and the 0-instance
              // case short-circuits with SKIPPED); repeatable blocks remain prohibited (0..N).
              if (this.definition?.isTerminal) {
                for (const param of this.action.parameters) {
                  const paramDef = (this.definition.parameters || []).find(p => p.name == param.name);
                  if (paramDef?.type !== 'dataBlock') continue;
                  const block = this.formConfig.data_blocks.find(b => b.id === param.value);
                  if (block && block.isGroupHead(this.formConfig.data_blocks)) {
                    if (this.formConfig.isPaymentActionName(this.definition.name) && block.is_optional && !block.is_repeatable) {
                      continue;
                    }
                    return false;
                  }
                }
              }
              return true;
            },

            /** 
             * Open the Modal to Create an action 
             * @param {stic_AwfFlow} flow The Flow of actions 
             * @param {boolean} isTerminal Indicates if it is a terminal action 
             * @returns {void} 
             */
            openCreate(flow, isTerminal, tab = null) {
              this._reloadDefinitions();
              this.isEdit = false;
              this.uiTab = tab === 'ui';
              this.flow = flow;
              this.original_id = '';

              this.currentStep = 1;

              // For creation, we start without a definition: A definition must be selected.
              // NOTE: action is NOT nulled here — keeping the previous action avoids Alpine
              // "Cannot read properties of null" errors when x-if step-2 expressions (data-model
              // via editableText) are re-evaluated reactively before the x-if removes the DOM.
              // Step 2 won't show because `definition` is null (x-if guard is false).
              this.definition = null;
              this.isTerminalFilter = isTerminal;
              this.selectedActionDefName = '';

              // We pre-select the first available category
              this.selectedCategory = '';
              const cats = this.availableCategories;
              if (cats.length > 0) this.selectedCategory = cats[0].id;

              this.isOpen = true;
              this.syncConditionState();
            },

            /** 
             * Open the Modal to Edit an action 
             * @param {stic_AwfFlow} flow The Flow of actions 
             * @param {stic_AwfAction} action The action to edit 
             * @returns {void} 
             */
            openEdit(flow, action, tab = null) {
              this._reloadDefinitions();
              this.isEdit = true;
              this.uiTab = tab === 'ui';
              this.flow = flow;
              this.original_id = action.id;
              
              this.currentStep = 2;

              // Retrieve definition and visual state
              this.definition = this.allDefinitions.find(d => d.name == action.name);
              if (!this.definition) { console.error("Definition not found for action: " + action.name); return; }

              this.selectedCategory = this.definition.category;
              this.selectedActionDefName = this.definition.name;

              // Clone the action into a LOCAL variable first, to avoid Alpine reactivity errors
              let tempAction = new stic_AwfAction(action);

              // Adapt parameter values for UI display
              if (tempAction.parameters && this.definition.parameters) {
                tempAction.parameters.forEach(param => {
                  const paramDef = this.definition.parameters.find(p => p.name === param.name);
                  if (paramDef) {
                    
                    // Real Type Resolution (Polymorphism of optionSelector)
                    let actualType = paramDef.type;
                    let actualDataType = paramDef.dataType;

                    if (paramDef.type === 'optionSelector' && param.selectedOption) {
                        const optDef = (paramDef.selectorOptions || []).find(o => o.name === param.selectedOption);
                        if (optDef) {
                            if (optDef.resolvedType) actualType = optDef.resolvedType;
                            if (optDef.resolvedDataType) actualDataType = optDef.resolvedDataType;
                        }
                    }

                    // Transformations according to the real type
                    
                    // Adaptation for Textarea (replacing literal \n with real line breaks)
                    if ((actualDataType === 'textarea' || actualType === 'textarea') && typeof param.value === 'string') {
                      param.value = param.value.replace(/\\+n/g, '\n');
                    }

                    // Normalization for Multiple Selects (Always Guarantee a Pure Array)
                    if (actualType === 'field_list') {
                      if (typeof param.value === 'string') {
                        // If it is a string (ex: "Field1,Field2" or ""), we convert it
                        param.value = param.value.trim() !== '' ? param.value.split(',').map(s => s.trim()) : [];
                      }
                      else if (!Array.isArray(param.value)) {
                        // If it is null, undefined, or anything else, we set it to an empty array
                        param.value = [];
                      }
                    }
                  }
                });
              }

              this.action = tempAction;
              this._activeConditionFieldDef = null;
              this.isOpen = true;
              this.syncConditionState();
            },

            goToStep2() {
                if (!this.selectedActionDefName) return;
                
                this.onActionChange(); 
                this.currentStep = 2;
            },

            goBackToStep1() {
                this.currentStep = 1;
            },

            /** 
             * Manages the change of action selected in the selector (creation mode) 
             * @returns {void} 
             */
            onActionChange() {
                if (!this.selectedActionDefName) return;

                const def = this.allDefinitions.find(d => d.name == this.selectedActionDefName);
                if (!def) return;

                this.definition = def;
                
                // If it is a terminal action, we assign order to 999
                const defaultOrder = def.isTerminal ? 999 : (def.order ?? 0);

                // Create an empty instance based on the definition
                let tempAction = new stic_AwfAction({
                  name: def.name,
                  title: def.title,
                  text: def.title, // By default the title
                  description: def.description,
                  category: def.category,
                  is_terminal: def.isTerminal,
                  continue_on_error: def.defaultContinueOnError || false,
                  order: defaultOrder,
                  is_user_selectable: true,
                  flow_success_text: def.flowSuccessLabel || utils.translate("LBL_FLOW_DEFERRED_MAIN"),
                  flow_error_text: def.flowErrorLabel || utils.translate("LBL_FLOW_ONERROR"),
                });

                // Initialize empty parameters according to the definition
                tempAction.parameters = (def.parameters || []).map(pDef => {
                  let initialValue = pDef.defaultValue;
                  let initialValueText = '';
                  let initialSelectedOption = '';
                  if (pDef.type === 'field_list') initialValue = [];

                  // Boolean parameters render as a checkbox bound to a real
                  // boolean: a string default ('1') would leave it unchecked
                  if (pDef.dataType === 'boolean') {
                    initialValue = initialValue === '1' || initialValue === 'true';
                  }

                  if (pDef.type === 'optionSelector' && pDef.defaultValue) {
                    initialSelectedOption = pDef.defaultValue;
                    const selectedOptionDef = (pDef.selectorOptions || []).find(o => o.name == initialSelectedOption);
                    if (selectedOptionDef && selectedOptionDef.resolvedType === 'empty') {
                      // Options without a value are pre-filled with their name to pass the required validation
                      initialValue = selectedOptionDef.name;
                      initialValueText = selectedOptionDef.text;
                    }
                  }

                  return new stic_AwfActionParameter({
                    name: pDef.name,
                    text: pDef.text,
                    type: pDef.type,
                    dataType: pDef.dataType,
                    required: pDef.required,
                    value: initialValue,
                    value_text: initialValueText,
                    selectedOption: initialSelectedOption
                  });
                });

                this.action = tempAction;
                this.syncConditionState();
            },

            /** 
             * Manages the change of option in the option selector of a parameter 
             * If the option is of type 'empty', assign an automatic value to pass the validation. 
             * If not, clear the value. 
             * @param {stic_AwfActionParameter} param The parameter being edited 
             * @param {object} paramDef The parameter definition (DTO) 
             */
            onParamOptionChange(param, paramDef) {
              const selectedOptDef = paramDef.selectorOptions.find(o => o.name == param.selectedOption);
              
              if (selectedOptDef && selectedOptDef.resolvedType === 'empty') {
                  param.value = selectedOptDef.name;
                  param.value_text = selectedOptDef.text;
              } else if (selectedOptDef && selectedOptDef.resolvedType === 'field_list') {
                  param.value = [];
                  param.value_text = '';
              } else {
                  param.value = '';
                  param.value_text = '';
              }
            },

            /**
             * AWF Paso 3 §2.1 — Motor Group of the action being edited.
             * Delegates to formConfig.getActionMotorGroup(action).
             * @param {stic_AwfAction} action
             * @returns {object|null} { rootBlockId, groupTitle, isRoot } or null
             */
            getActionMotorGroup(action) {
              return this.formConfig.getActionMotorGroup(action);
            },

            /**
             * AWF Paso 3 §2.3 — Disjoint-groups filter for parameter block selectors.
             * Returns true if `block` is allowed given the action's current Motor Group:
             *  - Terminal/global actions: only scalar blocks (no repeatable group).
             *  - If the action already has a Motor Group X: allow blocks of Grup X (root + children/subgroups)
             *    AND scalar blocks (no motor group). Block from a disjoint repeatable group → false.
             *  - If the action has no Motor Group yet: all blocks allowed.
             * @param {stic_AwfDataBlock} block
             * @param {stic_AwfAction} action
             * @returns {boolean}
             */
            isBlockAllowedForAction(block, action) {
              if (!block || !action) return true;
              // Terminal/global actions cannot bind to any repeatable group (§3.2)
              if (action.is_terminal) {
                const motor = this.formConfig.getBlockMotorGroup(block);
                return !motor;
              }
              const motorGroup = this.formConfig.getActionMotorGroup(action);
              if (!motorGroup) return true; // No motor group yet: everything allowed
              // Action already bound to a motor group → only same group (incl. subgroups) + scalars
              const blockMotor = this.formConfig.getBlockMotorGroup(block);
              if (!blockMotor) return true; // scalar: allowed as constant (§2.2)
              return blockMotor.id === motorGroup.rootBlockId;
            },

            /** 
             * Returns the list of Data Blocks available to assign in the parameters 
             * @param {Array} supportedModules List of Data Block modules to display 
             * @param {stic_AwfAction} [action] Current action (for disjoint-groups filtering, §2.3)
             * @returns {Array} List of {id, text, module} data blocks 
             */
            getSupportedDataBlocksList(supportedModules = [], action = null) {
              let blocks = [];
              if (!supportedModules) supportedModules = [];

              this.data_blocks.forEach(b => {
                if ((supportedModules.length == 0 || supportedModules.includes(b.module)) &&
                    this.isBlockAllowedForAction(b, action)) {
                  blocks.push({
                    id: b.id, 
                    text: `${b.text} (${b.getModuleText()})`,
                    module: b.module,
                  })
                }
              });
              return blocks;
            }, 

            /** 
             * Returns the list of fields available in the form 
             * @param {Array} supportedDataTypes List of the data types of the fields to display 
             * @param {stic_AwfAction} [action] Current action (for disjoint-groups filtering, §2.3)
             * @returns List of {id, text, typeInActions} fields 
             */
            getSupportedFieldsList(supportedDataTypes = [], action = null) {
              // Format value: "BlockName.FieldName" / "_detached.BlockName.FieldName"
              let fields = [];
              if (!supportedDataTypes) supportedDataTypes = [];

              this.data_blocks.forEach(block => {
                  if (!this.isBlockAllowedForAction(block, action)) return;
                  block.fields.forEach(field => {
                      const typeInActions = field.getTypeInActions();
                      if (supportedDataTypes.length == 0 || supportedDataTypes.includes(typeInActions)) {
                        const prefix = field.type_field === 'unlinked' ? `_detached.${block.name}.` : `${block.name}.`;
                        fields.push({
                            id: prefix + field.name,
                            text: `${block.text} » ${field.label || field.text_original}`,
                            typeInActions: typeInActions
                        });
                      }
                  });
              });
              return fields;
            },

            /**
             * AWF Paso 3 §3.1 / §3.2 — Fields available for the action's execution condition.
             * - If the action has NO motor group yet (no repeatable block referenced): ALL fields
             *   are shown (scalars + repeatable), so the user can pick any field freely.
             * - If the action already has a Motor Group X: only fields of Grup X + scalar fields
             *   (disjoint repeatable groups are excluded, §2.3).
             * - Terminal/global actions: only scalar fields (§3.2).
             * @param {stic_AwfAction} [action]
             * @returns {Array} List of {id, label} fields for the condition <stic-select>
             */
            availableFieldsInFormForCondition(action = null) {
              const fields = [];
              const isTerminal = action && action.is_terminal;
              const motorGroup = (!isTerminal && action) ? this.formConfig.getActionMotorGroup(action) : null;
              this.data_blocks.forEach(block => {
                const blockMotor = this.formConfig.getBlockMotorGroup(block);
                // Terminal actions: only scalar fields (§3.2)
                if (isTerminal && blockMotor) return;
                // Non-terminal with a motor group: exclude disjoint repeatable groups (§2.3)
                if (motorGroup && blockMotor && blockMotor.id !== motorGroup.rootBlockId) return;
                // No motor group yet: all fields allowed (scalars + repeatable)
                block.fields.forEach(field => {
                  if (field.type_field === 'fixed') return;
                  const fullName = block.getFieldInputName(field);
                  const label = field.label || field.text_original;
                  fields.push({ id: fullName, label: `${block.text} » ${utils.fromFieldLabelText(label)}` });
                });
              });
              return fields;
            },
            get availableFieldsInFormForConditionForSelect() {
              return this.availableFieldsInFormForCondition(this.action);
            },

            getParameterValueInputType(paramDataType) {
              const dataType  = (!paramDataType || paramDataType == '') ? 'text' : paramDataType;
              if (['text', 'date', 'datetime-local', 'time', 'email', 'tel', 'url'].includes(dataType)) return dataType;
              if (['integer', 'float'].includes(dataType)) return 'number';
              if (dataType == 'boolean') return 'checkbox';
              return '';
            },

            /** 
             * Closes the editing mode of an action 
             */
            close() {
              this.isOpen = false;
            },

            /** 
             * Save the changes of the edition (or creation) of an action 
             * @returns {void} 
             */
            saveChanges() {
              const form = document.getElementById('ModalActionConfigForm');
              // Execute the native function to check input validity and show errors
              if (form && !form.reportValidity()) {
                return; // Si no es valido, abortamos el proceso
              }
              if (!this.isValid) {
                alert(utils.translate('LBL_ACTION_PARAM_MISSING_MESSAGE'));
                return;
              }

              // Terminal actions: several are allowed when they have an execution condition, 
              // but there can be at most one unconditional terminal action
              const isConditioned = this.isConditionedTerminal(this.action);
              if (this.action.is_terminal && !isConditioned &&
                  this.flow?.hasUnconditionalTerminal(this.isNewAction ? null : this.original_id)) {
                alert(utils.translate('LBL_TERMINAL_UNCONDITIONAL_DUPLICATE'));
                return;
              }

              // Recalculate action before saving
              this._recalculateAction(this.action, this.definition);

              // Form actions (UI) have no server-side execution: 
              // no conditions and no error-handling flags apply to them
              if (this.definition?.type === 'UI') {
                this.action.conditions = [];
                this.action.continue_on_error = false;
              }

              this.formConfig.upsertAction(
                this.action, 
                this.definition.type, 
                this.flow, 
                this.isNewAction ? null : this.original_id
              );

              // A manual terminal saved into flow '0' must sit AFTER
              // the payment actions (Option A: a terminal OK would end the flow before the
              // payment action runs). The ordering enforcement repositions it.
              if (this.action.is_terminal && this.flow && this.flow.id == '0' && !this.formConfig.isPaymentActionName(this.action.name)) {
                this.formConfig.enforcePaymentActionsOrdering();
              }

              // Unconditional terminal actions act as the fallback of the flow (#1670):
              // keep them always at the end of their flow. In flow '0' the payment-actions
              // ordering enforcement above has already placed this terminal after them.
              if (this.action.is_terminal && !isConditioned && this.flow) {
                const index = this.flow.actions.findIndex(a => a.id === this.action.id);
                if (index !== -1 && index !== this.flow.actions.length - 1) {
                  this.flow.actions.splice(index, 1);
                  this.flow.actions.push(this.action);
                }
              }

              this.close();
            },

            /**
             * Indicates whether a terminal action has an execution condition
             * configured (same rule used by the condition badge in Step 3).
             * @param {stic_AwfAction} action The action
             * @returns {boolean}
             */
            isConditionedTerminal(action) {
              return !!(action?.conditions?.length > 0 && action.conditions[0].field_name);
            },

            /** 
             * Reconstructs the parameters and recalculates the requirements of an action based on its definition and current values. 
             * @param {stic_AwfAction} action The action to process (changes in-place) 
             * @param {object} definition The definition of the action (ActionDefinitionDTO) 
             * @returns {void} 
             */
            _recalculateAction(action, definition) {
              const newParams = [];
              const requisiteActions = new Set();

              // Iterate over the DEFINITION (the source of truth)
              (definition.parameters || []).forEach(paramDef => {
                // Look for the current value that the action had (if it existed)
                const currentParam = action.parameters.find(p => p.name == paramDef.name);

                // Build the parameter ensuring updated structure
                const newParam = new stic_AwfActionParameter({
                  name: paramDef.name,
                  text: paramDef.text,
                  type: paramDef.type,
                  dataType: paramDef.dataType,
                  required: paramDef.required,
                        
                  // We preserve the edited value or use the default
                  value: currentParam ? currentParam.value : paramDef.defaultValue,
                  value_text: currentParam ? currentParam.value_text : '', 
                  selectedOption: currentParam ? currentParam.selectedOption : ''
                });
                    
                newParams.push(newParam);

                // 2. Recalculation of Requisites (Requisite Actions)
                // Check if this parameter points to a DataBlock
                const paramIsDataBlock = (paramDef.type === 'dataBlock') || 
                                         (paramDef.selectorOptions || []).find(o => o.name == newParam.selectedOption)?.resolvedType === 'dataBlock';

                if (paramIsDataBlock && newParam.value) {
                  const requiredBlock = this.data_blocks.find(b => b.id == newParam.value);
                  if (requiredBlock && requiredBlock.save_action_id) {
                    requisiteActions.add(requiredBlock.save_action_id);
                  }
                }
              });

              // 3. Update the action
              action.parameters = newParams;
              action.requisite_actions = Array.from(requisiteActions); //
            },

            /** 
             * Updates the definition of the active field for the condition 
             * @param {string} fieldName HTML number of the field 
             */
            updateActiveConditionFieldDef(fieldName) {
              if (!fieldName) {
                this._activeConditionFieldDef = null;
                return;
              }
              const newDef = this.formConfig.getFieldDefinitionByHtmlName(fieldName);
              if (this._activeConditionFieldDef && this._activeConditionFieldDef.name !== newDef?.name) {
                if (this.action && this.action.conditions && this.action.conditions.length > 0) {
                  this.action.conditions[0].value = '';
                }
              }

              const currentValue = this.action.conditions[0]?.value;
              this._activeConditionFieldDef = this.formConfig.getFieldDefinitionByHtmlName(fieldName);

              if (this._activeConditionFieldDef && currentValue !== undefined && currentValue !== null) {
                // Force reactivity to get the correct value
                setTimeout(() => { 
                  if(this.action && this.action.conditions && this.action.conditions.length > 0) 
                    this.action.conditions[0].value = currentValue; 
                }, 50);
              }
            },

            /** 
             * Synchronizes the status of the condition according to the action data 
             */
            syncConditionState() {
              if (this.action && this.action.conditions && this.action.conditions.length > 0) {
                this.applyCondition = true;
                this.updateActiveConditionFieldDef(this.action.conditions[0].field_name);
              } else {
                this.applyCondition = false;
                this._activeConditionFieldDef = null;
              }
            },
          });
        }
      },

      /** 
       * Indicates whether an action can be edited 
       * @param {stic_AwfAction} action The action 
       * @returns {boolean} 
       */
      canEditAction(action) {
        return action.is_user_selectable;
      },

      /** 
       * Indicates whether an action can be deleted 
       * @param {stic_AwfAction} action The action 
       * @returns {boolean} 
       */
      canRemoveAction(action) {
        return action.is_user_selectable;
      },

      /** 
       * Removes an action from the flow 
       * @param {stic_AwfAction} action The action to remove 
       * @return {void} 
       */
       removeAction(action) {
         // Confirmation before permanently removing the action
         if (!confirm(utils.translate('LBL_ACTION_DELETE_CONFIRM'))) return;
         this.formConfig.removeAction(this.flow.id, action.id)
       },

      /**
       * Indicates if an action can be moved up
       * @param {stic_AwfAction} action The action
       * @returns {boolean}
       */
      canMoveUpAction(action) {
        if (action.is_fixed_order) return false;

        const index = this.actions.findIndex(a => a.id == action.id);
        if (index <= 0) return false;

        const prevAction = this.actions[index - 1];
        if (prevAction.is_fixed_order) return false;

        // Manual actions cannot move past automatic actions
        if (!action.is_automatic && prevAction.is_automatic) return false;

        if ((action.requisite_actions || []).includes(prevAction.id)) return false;

        return true;
      },

      /** 
       * Move an action up 
       * @param {stic_AwfAction} action The action 
       * @returns {void} 
       */
      moveUpAction(action) {
        if (!this.canMoveUpAction(action)) return;

        // Splice the real flow array: the displayed list may be a filtered view
        const displayed = this.actions;
        const previousAction = displayed[displayed.findIndex(a => a.id == action.id) - 1];
        const real = this.flow.actions;
        const realIndex = real.findIndex(a => a.id == action.id);
        const previousRealIndex = real.findIndex(a => a.id == previousAction.id);

        real.splice(realIndex, 1);
        real.splice(previousRealIndex, 0, action);
      },

      /**
       * Indicates if an action can be moved down
       * @param {stic_AwfAction} action The action
       * @returns {boolean}
       */
      canMoveDownAction(action) {
        if (action.is_fixed_order) return false;

        const index = this.actions.findIndex(a => a.id == action.id);
        if (index >= this.actions.length - 1) return false;

        const nextAction = this.actions[index + 1];
        if (nextAction.is_fixed_order) return false;

        // Manual actions cannot move past automatic actions
        if (!action.is_automatic && nextAction.is_automatic) return false;
        // Automatic actions cannot move past manual actions
        if (action.is_automatic && !nextAction.is_automatic) return false;

        if ((nextAction.requisite_actions || []).includes(action.id)) return false;

        return true;  
      },

      /** 
       * Move an action down 
       * @param {stic_AwfAction} action The action 
       * @returns {void} 
       */
      moveDownAction(action) {
        if (!this.canMoveDownAction(action)) return;

        // Splice the real flow array: the displayed list may be a filtered view
        const displayed = this.actions;
        const nextAction = displayed[displayed.findIndex(a => a.id == action.id) + 1];
        const real = this.flow.actions;
        const realIndex = real.findIndex(a => a.id == action.id);
        const nextRealIndex = real.findIndex(a => a.id == nextAction.id);

        real.splice(realIndex, 1);
        real.splice(nextRealIndex, 0, action);
      },

      /** 
       * Generates the descriptive label of the condition of an action 
       * @param {stic_AwfAction} action The action 
       * @returns {string} 
       */
      getActionConditionLabel(action) {
        if (!action.conditions || action.conditions.length === 0) return '';
        const cond = action.conditions[0];
        if (!cond.field_name) return '';

        // Get the label of the condition field
        const fieldDef = this.formConfig.getFieldDefinitionByHtmlName(cond.field_name);
        const label = fieldDef ? utils.fromFieldLabelText(fieldDef.label || fieldDef.text_original) : cond.field_name;
        
        // Get the formatted value
        let val = cond.value;
        if (fieldDef && (fieldDef.type == 'bool' || fieldDef.type == 'checkbox' || fieldDef.subtype_in_form == 'select_checkbox')) {
          if (val == '1' || val == 'true') {
            val = utils.translate('LBL_YES');
          } else if (val == '0' || val == 'false') {
            val = utils.translate('LBL_NO');
          }
        }

        return `${label} = ${val}`;
      }
    };
  }

  static editCrmRecordParamxData(paramName, initial_supportedModules) {
    return {
      supportedModules: initial_supportedModules,
      
      get param() {
        return Alpine.store('actionEditor').action.parameters.find(p => p.name == paramName);
      },
      
      selectedModule: '',
      rawId: '',
      
      get allowedModules() {
        const all = Object.values(STIC.enabledModules);
        if (!this.supportedModules || this.supportedModules.length === 0) return all;

        let allowed = all.filter(m => this.supportedModules.includes(m.name));
        // Include also the supported modules but not enabled 
        this.supportedModules.forEach(sm => {
          if (!allowed.find(m => m.name === sm)) {
            allowed.push({ name: sm, text: utils.translate(sm) });
          }
        });
        return allowed;
      },
      get allowedModulesForSelect() {
        return this.allowedModules.map(m => ({ id: m.name, label: m.text }));
      },


      init() {
        this.selectedModule = this.allowedModules[0].name;

        if (this.param.value && this.param.value.includes('|')) {
          const parts = this.param.value.split('|');
          this.selectedModule = parts[0];
          this.rawId = parts[1];
        } 
        this.$watch('selectedModule', (val) => this.updateParamValue());
        this.$watch('rawId', (val) => this.updateParamValue());
      },

      updateParamValue() {
        let newValue = '';
        if (this.selectedModule && this.rawId) {
          newValue = `${this.selectedModule}|${this.rawId}`;
        }
        this.param.value = newValue;
      },

      onModuleChange() {
        this.rawId = '';
        this.param.value_text = ''; 
        this.updateParamValue();
      },

      openPopUp(idBase, destModule, single=true) {
        let mode = 'single';
        if (single!=true) {
          mode = 'MultiSelect';
        }
        let objMap = {'id':`${idBase}_id`, 'name':`${idBase}_name`};
        open_popup(destModule, 600, 400, '', true, false,
          {
            'passthru_data': objMap,
            'field_to_name_array': objMap,
            'call_back_function': 'handle_open_popup'
          }, mode, true);
      },
      
    };
  }
}

/**
 * Alpine component for the Step 4 of the Wizard: Layout configuration
 */
class WizardStep4 {
  static mainStep4xData() {
    return {
      layoutTabSelected: 'design',
      isLoadingPreview: false,
      generatedHtml: '',
      previewTimeout: null,

      get bean() { return window.alpineComponent.bean; },
      get formConfig() { return window.alpineComponent.formConfig; },
      get data_blocks() { return this.formConfig.data_blocks; },
      get layout() { return this.formConfig.layout; },
      get sections() { return this.layout.structure; },

      // Server-rendered preview of the SAVED form (same URL step 5 uses): a
      // plain link with target="_blank" opens it and RELOADS refresh it.
      get previewUrl() {
        return `index.php?module=stic_AWF_Forms&action=renderPreviewForm&record=${this.bean?.id ?? ''}`;
      },

      get availableContainerTypes() {
        // Kept for backward compatibility of callers without a section context:
        // base container types (no 'tab' — it only applies to direct children
        // of a tabs container)
        const validCategories = ['panel', 'card', 'tabs'];
        return stic_AwfLayoutSection.containerType_in_formList().filter(c => validCategories.includes(c.id));
      },

      // True when the section is a DIRECT child of a 'tabs' container section:
      // then its only container type is 'tab' (a pane of the parent tabs).
      // True when the section is a tabs CONTAINER (either flavor)
      isTabsContainer(section) {
        return !!section && (section.containerType === 'card_tabs' || section.containerType === 'panel_tabs');
      },

      // True when the section is an accordion CONTAINER (either flavor)
      isAccordionContainer(section) {
        return !!section && (section.containerType === 'card_accordion' || section.containerType === 'panel_accordion');
      },

      // A 'tab_item' / 'accordion_item' section is a pane/item: its title IS the
      // tab label / accordion header (always shown, never collapsible alone)
      isItemSection(section) {
        return !!section && (section.containerType === 'tab_item' || section.containerType === 'accordion_item');
      },

      // True when the section is a DIRECT child of a tabs container section:
      // then its only container type is 'tab_item' (a pane of the parent tabs).
      isDirectChildOfTabs(section) {
        const parent = this.getParentSectionOf(section);
        return this.isTabsContainer(parent);
      },

      // True when the section is a DIRECT child of an accordion container:
      // then its only container type is 'accordion_item'.
      isDirectChildOfAccordion(section) {
        const parent = this.getParentSectionOf(section);
        return this.isAccordionContainer(parent);
      },

      // Identify the group's instance-template child by marker or legacy item type.
      isGroupTemplateChild(section) {
        if (section?.groupTemplate !== true && section?.containerType !== 'tab_item' && section?.containerType !== 'accordion_item') return false;
        const parent = this.getParentSectionOf(section);
        return !!parent && parent.isGroupSection === true;
      },

      // The internal template is not rendered as a separate step-4 node.
      getGroupTemplate(section) {
        if (!section || !this.isGroupSection(section)) return null;
        return section.elements.find(el => el.type === 'section' && el.groupTemplate === true) || null;
      },

      isGroupTemplateSection(section) {
        return stic_AwfMovePolicy.isTemplate(section);
      },

      // Children rendered inside a section card in step 4. A group section's
      // template child is an internal wrapper: its children (the per-block host
      // sections) are shown directly inside the group card, so the user can
      // order the fields without seeing the template node.
      getSectionBodyElements(section) {
        const template = this.getGroupTemplate(section);
        return template ? template.elements : (section ? section.elements : []);
      },

      // Hidden fields render as bare <input type="hidden"> in the final form:
      // they have no visual position, so step 4 does not draw them. They are
      // still configurable in step 3 and the layout re-syncs them on change.
      isHiddenFieldElement(element) {
        const field = this.getField(element);
        return !!field && field.type_in_form === 'hidden';
      },
      getVisibleSectionBodyElements(section) {
        return this.getSectionBodyElements(section).filter(e => !this.isHiddenFieldElement(e));
      },
      getHiddenFieldCount(section) {
        const elements = this.getSectionBodyElements(section);
        let count = elements.filter(e => this.isHiddenFieldElement(e)).length;
        elements.forEach(e => {
          if (e.type === 'datablock') count += this.getFields(e).filter(f => f.type_in_form === 'hidden').length;
        });
        return count;
      },
      getVisibleBlockFields(element) {
        return this.getFields(element).filter(f => f.type_in_form !== 'hidden');
      },

      // True when `section` is the SOLE content section of its group: the group
      // has exactly one data-block host, so its title is hidden and the singular
      // record name comes from its block — its own configuration panel has no
      // effect, so the wizard hides its gear button (nothing to configure).
      isSoleGroupContentSection(section) {
        if (!section) return false;
        const template = this.getParentSectionOf(section);
        if (!template || !this.isGroupTemplateSection(template)) return false;
        const group = this.getParentSectionOf(template);
        if (!group || !this.isGroupSection(group)) return false;
        const contentSections = (template.elements || []).filter(el => el.type === 'section');
        return contentSections.length === 1 && contentSections[0].id === section.id;
      },

      // Singular record name: the group ROOT block's element_singular_name
      // (defined in step 2) is the single source of truth; the internal
      // template's title mirrors it (refreshed on every sync).
      getGroupTemplateTitle(section) {
        const root = this.getGroup(section) || this.getSubgroupHead(section);
        if (root && root.element_singular_name) return root.element_singular_name;
        const template = this.getGroupTemplate(section);
        return template ? (template.title || '') : '';
      },

      setGroupTemplateTitle(section, value) {
        // Write to the BLOCK (step 2's field) and mirror it live on the template
        const root = this.getGroup(section) || this.getSubgroupHead(section);
        if (root) root.element_singular_name = value;
        const template = this.getGroupTemplate(section);
        if (template) template.title = value;
      },

      // Keeps the internal template chrome DERIVED from the group while editing
      // (the same rules the sync enforces): containerType, showTitle, subtitle
      // and collapsibility are never edited on the template directly.
      syncGroupTemplateChrome(section) {
        const template = this.getGroupTemplate(section);
        if (!template) return;
        const isTabs = this.isTabsContainer(section);
        const isAccordion = this.isAccordionContainer(section);
        const isTabbed = isTabs || isAccordion;
        // The repeating "Elements" template is a CARD (border + title) unless
        // the group is a tabs/accordion container (then it is the matching item)
        template.containerType = isTabs ? 'tab_item' : (isAccordion ? 'accordion_item' : 'card');
        template.showTitle = true;
        template.subtitle = '';
        template.isCollapsible = isTabbed ? false : !!section.isCollapsible;
        template.isCollapsed = (!isTabbed && section.isCollapsible) ? !!section.isCollapsed : false;
      },

      // Container options for a section: a direct child of tabs/accordion can
      // only be the matching item; a group's template child offers panel/card
      // when its parent group is not a tabs/accordion container (with a
      // tabs/accordion parent the template IS an item: locked); otherwise
      // panel/card/tabs/accordion.
      getAvailableContainerTypes(section) {
        if (this.isDirectChildOfTabs(section)) {
          const tabOption = stic_AwfLayoutSection.containerType_in_formList().find(c => c.id === 'tab_item')
            ?? { id: 'tab_item', text: utils.translate('LBL_SECTION_CONTAINER_TAB_ITEM') };
          return [tabOption];
        }
        if (this.isDirectChildOfAccordion(section)) {
          const itemOption = stic_AwfLayoutSection.containerType_in_formList().find(c => c.id === 'accordion_item')
            ?? { id: 'accordion_item', text: utils.translate('LBL_SECTION_CONTAINER_ACCORDION_ITEM') };
          return [itemOption];
        }
        if (this.isGroupTemplateChild(section)) {
          const parent = this.getParentSectionOf(section);
          const parentIsTabs = this.isTabsContainer(parent);
          const parentIsAccordion = this.isAccordionContainer(parent);
          const validIds = parentIsTabs ? ['tab_item'] : (parentIsAccordion ? ['accordion_item'] : ['panel', 'card']);
          const list = stic_AwfLayoutSection.containerType_in_formList();
          if (parentIsTabs && !list.some(c => c.id === 'tab_item')) list.push({ id: 'tab_item', text: utils.translate('LBL_SECTION_CONTAINER_TAB_ITEM') });
          if (parentIsAccordion && !list.some(c => c.id === 'accordion_item')) list.push({ id: 'accordion_item', text: utils.translate('LBL_SECTION_CONTAINER_ACCORDION_ITEM') });
          return list.filter(c => validIds.includes(c.id));
        }
        // An OPTIONAL, non-repeatable group whose content is a SINGLE section:
        // tabs/accordion would render a lone tab/header (pointless), so the
        // group only offers plain panel/card.
        if (this.isGroupSection(section)) {
          const group = this.getGroup(section);
          const template = this.getGroupTemplate(section);
          const contentSections = template ? (template.elements || []).filter(el => el.type === 'section') : [];
          if (group && group.is_optional && !group.is_repeatable && contentSections.length === 1) {
            return stic_AwfLayoutSection.containerType_in_formList().filter(c => ['panel', 'card'].includes(c.id));
          }
        }
        const validCategories = ['panel', 'card', 'card_tabs', 'panel_tabs', 'card_accordion', 'panel_accordion'];
        return stic_AwfLayoutSection.containerType_in_formList().filter(c => validCategories.includes(c.id));
      },

      // Side effects of changing a section's container type:
      //  - a tabs/accordion container turns its DIRECT section children into the
      //    matching items ('tab_item' / 'accordion_item'; title forced on,
      //    collapse off) and groups any direct NON-section elements into a new child item 
      //  - leaving tabs/accordion reverts the items to plain panels.
      handleContainerTypeChange(section, newType) {
        if (!section) return;
        const newIsTabs = this.isTabsContainer({ containerType: newType });
        const newIsAccordion = this.isAccordionContainer({ containerType: newType });
        if (newIsTabs || newIsAccordion) {
          // The PARENT's own showTitle is left untouched: a tabs/accordion
          // container honors it like a plain panel/card (off = no header, just
          // the bar/headers and their items). Its child ITEMS always need their
          // title, since it IS the tab label / accordion header.
          // Collapsible flags are NOT reset: they only apply while a visible
          // header exists (the wizard already hides them with showTitle).
          // Non-section elements cannot live in the container: group them into a new child item
          const itemType = newIsAccordion ? 'accordion_item' : 'tab_item';
          const nonSectionElements = section.elements.filter(el => el.type !== 'section');
          if (nonSectionElements.length > 0) {
            const item = new stic_AwfLayoutSection({ title: utils.translate('LBL_SECTION_NO_TITLE') });
            item.containerType = itemType;
            item.showTitle = true;
            item.isCollapsible = false;
            item.isCollapsed = false;
            item.elements = nonSectionElements;
            section.elements = section.elements.filter(el => el.type === 'section');
            section.elements.push(item);
          }
          // Empty tabs/accordion containers need one item.
          if (!section.elements.some(el => el.type === 'section')) {
            const item = new stic_AwfLayoutSection({ title: utils.translate('LBL_SECTION_NO_TITLE') });
            item.containerType = itemType;
            item.showTitle = true;
            item.isCollapsible = false;
            item.isCollapsed = false;
            section.elements.push(item);
          }
          section.elements.forEach(el => {
            if (el.type === 'section' && el.containerType !== itemType) {
              el.containerType = itemType;
              el.showTitle = true;
            }
          });
        } else {
          section.elements.forEach(el => {
            if (el.type === 'section' && (el.containerType === 'tab_item' || el.containerType === 'accordion_item')) {
              el.containerType = 'panel';
            }
          });
        }
        // Keep internal template chrome derived from its group section.
        // keep it consistent immediately, not only on the next sync
        if (this.isGroupSection(section)) this.syncGroupTemplateChrome(section);
      },


      init() {
        this.formConfig.syncLayoutWithDataBlocks();
        if (this.layoutTabSelected === 'preview') {
            this.refreshPreview();
        }

        this.$watch('layoutTabSelected', (val) => {
            if (val === 'preview') {
                this.refreshPreview();
            }
        });
        this.$watch('formConfig.layout', (val) => {
            if (this.layoutTabSelected === 'preview') {
                this.debouncedPreview();
            }
        });
      },
      debouncedPreview() {
        if (this.previewTimeout) clearTimeout(this.previewTimeout);
        
        // Set next refresh in 1000ms
        this.previewTimeout = setTimeout(() => {
            this.refreshPreview();
        }, 1000);
      },

      async refreshPreview() {
        if (this.previewTimeout) clearTimeout(this.previewTimeout);
        if (this.isLoadingPreview) return;

        this.isLoadingPreview = true;
        this.generatedHtml = utils.translate('LBL_PREVIEW_LOADING');

        await this.$nextTick();
        const iframe = this.$refs.previewFrame;
          
        if (!iframe) {
          console.error("Iframe not found");
          this.isLoadingPreview = false;
          return;
        }

        try {
          const response = await fetch("index.php?module=stic_AWF_Forms&action=renderPreview", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              id: this.bean.id || 'preview_id',
              config: this.formConfig.toJSONString()
            })
          });

          if (response.ok) {
            this.generatedHtml = await response.text();
            this.$nextTick(() => {
              iframe.onload = function() {
                  const height = iframe.contentWindow.document.body.scrollHeight;
                  iframe.style.height = height + 'px';
              };
                          
              // Inject HTML
              const doc = iframe.contentWindow.document;
              doc.open();
              doc.write(this.generatedHtml);
              doc.close();
            });
          } else {
            console.error("Error generating preview");
          }
        } catch (e) {
          this.generatedHtml = utils.translate('LBL_PREVIEW_LOAD_ERROR');
          console.error("Connection error", e);
        } finally {
          this.isLoadingPreview = false;
        }
      },

      createSection() {
        this.sections.push(new stic_AwfLayoutSection({
          title: utils.translate('LBL_SECTION_NO_TITLE'),
        }));
      },

      /**
       * Restores the sections to their DEFAULT state: wipes the whole layout
       * structure and lets the sync regenerate the sections that the CURRENT
       * data blocks would define from scratch (removes any intricate manual
       * configuration made in this step). Requires confirmation.
       */
      resetSectionsToDefaults() {
        if (!confirm(utils.translate('LBL_LAYOUT_RESET_SECTIONS_CONFIRM'))) return;
        this.formConfig.layout.structure = [];
        this.formConfig.syncLayoutWithDataBlocks();
      },

      canDeleteSection(section) {
        // Protect the group's internal instance template; delete the group instead.
        // Legacy tab_item/accordion_item children are recognized too.
        if (section && (section.groupTemplate === true || section.containerType === 'tab_item' || section.containerType === 'accordion_item') && this.isGroupSection(this.getParentSectionOf(section))) {
          return false;
        }
        // Delete only sections with no content at any depth.
        const hasContent = (sec) => sec.elements.some(el =>
          (el.type === 'datablock' || el.type === 'field') || (el.type === 'section' && hasContent(el)));
        return !hasContent(section);
      },

      deleteSection(section) {
        if (!this.canDeleteSection(section)) return;
        const arr = this.getParentSectionOf(section)?.elements || this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        if (idx >= 0) arr.splice(idx, 1);
      },

      canMoveUpSection(section) {
        const arr = this.getParentSectionOf(section)?.elements || this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        return idx > 0;
      },

      moveUpSection(section) {
        // Swap with the ADJACENT sibling, whether it is a section or an element
        // (field/block): a nested section must be able to move past a field at
        // the same level, including non-section elements.
        const arr = this.getParentSectionOf(section)?.elements || this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        if (idx <= 0) return;
        const [item] = arr.splice(idx, 1);
        arr.splice(idx - 1, 0, item);
      },

      canMoveDownSection(section) {
        const arr = this.getParentSectionOf(section)?.elements || this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        return idx >= 0 && idx < arr.length - 1;
      },

      moveDownSection(section) {
        const arr = this.getParentSectionOf(section)?.elements || this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        if (idx < 0 || idx >= arr.length - 1) return;
        const [item] = arr.splice(idx, 1);
        arr.splice(idx + 1, 0, item);
      },

      getDataBlock(element) {
        // Both block and field elements reference the data block through ref_id
        if (element.type == 'datablock' || element.type == 'field') {
          return this.data_blocks.find(d => d.id == element.ref_id);
        }
        return null;
      },

      isGroupSection(section) {
        // Group identity is explicit and valid at any nesting depth.
        return stic_AwfMovePolicy.isGroup(section);
      },

      isWithinGroupSection(section) {
        // True when the section or any ancestor is a designated group.
        return stic_AwfMovePolicy.withinGroup(section, this.sections);
      },

      groupName(section) {
        const group = this.getGroup(section) || this.getSubgroupHead(section);
        if (!group) return null;

        return group.group_title || group.text || '';
      },

      getGroup(section) {
        // The group's root block comes from the section's explicit
        // reference (robust to content changes: unbundled fields, moved elements).
        // Nested heads also own designated sections and must resolve their badges.
        if (!this.isGroupSection(section)) return null;
        const block = section.getGroupBlock(this.data_blocks);
        if (!block || !block.isGroupHead(this.data_blocks)) return null;
        return block;
      },

      // Legacy plain host for a nested subgroup inside a designated group.
      getSubgroupHead(section) {
        if (!section || this.isGroupSection(section) || !this.isWithinGroupSection(section)) return null;
        for (const el of section.elements) {
          if (el.type !== 'datablock') continue;
          const block = this.getDataBlock(el);
          if (block && block.group_root && block.isGroupHead(this.data_blocks)) return block;
        }
        return null;
      },

      isNestedGroupSection(section) {
        return !!this.getSubgroupHead(section);
      },

      // Unified accessor for the group header template: designated top-level
      // group sections and nested subgroup host sections.
      getSectionGroup(section) {
        return this.getGroup(section) || this.getSubgroupHead(section);
      },

      // The section (at any depth) that directly contains a nested section (or null)
      getParentSectionOf(section) {
        const findParent = (sections) => {
          for (const s of sections) {
            for (const el of s.elements) {
              if (el.type !== 'section') continue;
              if (el.id === section.id) return s;
              const found = findParent([el]);
              if (found) return found;
            }
          }
          return null;
        };
        return findParent(this.sections);
      },

      isNestedSection(section) {
        return !!this.getParentSectionOf(section);
      },

      // A nested section can move out of its parent only when the parent is NOT a
      // group section (sections can never leave their group section)
      canMoveSectionOut(section) {
        return stic_AwfMovePolicy.canMoveSectionOut(section, this.sections, this.data_blocks);
      },

      // Takes a nested section out of its (non-group) parent section and places it
      // at its parent's level (top level, or inside the grandparent section),
      // right after its former parent
      moveSectionOut(section) {
        if (!this.canMoveSectionOut(section)) return;
        const parent = this.getParentSectionOf(section);
        const grandparent = this.getParentSectionOf(parent);
        parent.elements = parent.elements.filter(el => el.id !== section.id);
        const arr = grandparent ? grandparent.elements : this.sections;
        const idx = arr.indexOf(parent);
        arr.splice(idx + 1, 0, section);
      },

      // Reserved target representing the top level of the form (outside all sections).
      // Only offered to standalone nested SECTIONS: blocks and fields must always
      // remain inside a section.
      getFormMoveTarget() {
        return stic_AwfMovePolicy.FORM_TARGET;
      },
      // Dropdown data for section moves — rules live in stic_AwfMovePolicy.
      getSectionMoveTargets(section) {
        return stic_AwfMovePolicy.sectionTargets(section, this.sections, this.data_blocks).map(s => s);
      },

      // Hierarchical section label: "Parent - Child - ..." (walks up the parents)
      getSectionLabel(section) {
        // The internal group template is hidden in step 4: a move into it
        // lands at the group's own level, so label it with the group's name.
        if (this.isGroupTemplateSection(section)) {
          const group = this.getParentSectionOf(section);
          return group ? this.getSectionLabel(group) : (section.title || utils.translate('LBL_SECTION_NO_TITLE'));
        }
        const own = section.title || utils.translate('LBL_SECTION_NO_TITLE');
        let parent = this.getParentSectionOf(section);
        // Skip the internal group template level (it is hidden in the UI)
        while (parent && this.isGroupTemplateSection(parent)) parent = this.getParentSectionOf(parent);
        return parent ? `${this.getSectionLabel(parent)} - ${own}` : own;
      },

      // Moves a section into another section (group-scope rules), or to the
      // form's top level via the "outside all sections" target
      moveSectionToSection(section, toSectionId) {
        if (!toSectionId) return;
        if (toSectionId === this.getFormMoveTarget().id) {
          this.moveSectionOut(section);
          return;
        }
        const target = this.findSectionById(toSectionId);
        if (!target || target.id === section.id) return;
        if (!this.getSectionMoveTargets(section).some(s => s.id === target.id)) return;

        const parent = this.getParentSectionOf(section);
        const arr = parent ? parent.elements : this.sections;
        const idx = arr.findIndex(el => el.id === section.id);
        if (idx >= 0) arr.splice(idx, 1);
        // The policy resolves group-section targets to their element template.
        const dest = stic_AwfMovePolicy.resolved(target, this.sections);
        dest.elements.push(section);

        // Container-type coherence against the REAL destination: a section
        // moved INTO a tabs/accordion container becomes the matching item
        // (title on, collapse off); an item moved out of it (or into a plain
        // section, e.g. a group's element template) reverts to a plain panel.
        if (this.isTabsContainer(dest)) {
          section.containerType = 'tab_item';
          section.showTitle = true;
          section.isCollapsible = false;
          section.isCollapsed = false;
        } else if (this.isAccordionContainer(dest)) {
          section.containerType = 'accordion_item';
          section.showTitle = true;
          section.isCollapsible = false;
          section.isCollapsed = false;
        } else if (section.containerType === 'tab_item' || section.containerType === 'accordion_item') {
          section.containerType = 'panel';
        }
      },

      // Finds a section by ID at any level (top-level sections and nested sections)
      // Finds a section by ID at any depth (top-level and nested sections)
      findSectionById(id) {
        const find = (sections) => {
          for (const s of sections) {
            if (s.id == id) return s;
            for (const el of s.elements) {
              if (el.type !== 'section') continue;
              if (el.id == id) return el;
              const found = find([el]);
              if (found) return found;
            }
          }
          return null;
        };
        return find(this.sections);
      },
      // Dropdown data for element moves — rules live in stic_AwfMovePolicy.
      getMoveTargets(element, fromSection) {
        return stic_AwfMovePolicy.elementTargets(element, fromSection, this.sections, this.data_blocks);
      },

      // Adds a new (empty) nested section to ANY section,
      // like the top-level add-section button, and focuses its title editor
      addNestedSection(section) {
        const nested = new stic_AwfLayoutSection({ title: utils.translate('LBL_SECTION_NO_TITLE') });
        // A group section holds only its hidden element template: new content
        // goes directly into the template, next to the block host sections.
        const host = this.isGroupSection(section) ? (this.getGroupTemplate(section) || section) : section;
        host.elements.push(nested);

        // Once rendered: scroll to the new section card and start editing its title
        Alpine.nextTick(() => {
          const card = document.getElementById('sectionCard_' + nested.id);
          if (!card) return;
          card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          const titleEl = card.querySelector('h3[id^="sectionTitleEdit-"]');
          if (titleEl) {
            // Trigger the inline editor's dblclick on its display span, then focus the input
            const displaySpan = titleEl.querySelector('span');
            displaySpan?.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }));
            const input = card.querySelector(`input[id="sectionTitleEdit-${nested.id}_ctrl"]`);
            input?.focus();
          }
        });
      },

      getFields(element) {
        const block = this.getDataBlock(element);
        if (!block) return [];
        // Field elements (unbundled fields) preview only their own field
        if (element.type === 'field') {
          const field = block.fields.find(f => f.name === element.field_name);
          return field ? [field] : [];
        }
        return block.fields.filter(f => f.type_field != 'fixed');
      },

      // The field rendered by a field element (null for block elements)
      getField(element) {
        const block = this.getDataBlock(element);
        if (!block || element.type !== 'field') return null;
        return block.fields.find(f => f.name === element.field_name) || null;
      },

      canUnbundleElement(element) {
        if (!element || element.type !== 'datablock') return false;
        const block = this.getDataBlock(element);
        return !!block && block.fields.some(f => f.type_field !== 'fixed');
      },

      // Replaces a (scalar) block element by one field element per rendered field,
      // preserving its position inside the section.
      // NOTE: never trust the captured `index` (frozen when the card was created) —
      // resolve the CURRENT position by identity, or the splice would hit the wrong
      // element after the array changed.
      unbundleElement(element, section) {
        if (!this.canUnbundleElement(element)) return;
        const block = this.getDataBlock(element);
        const currentIndex = section.elements.findIndex(el => el.id === element.id);
        if (currentIndex < 0) return; // Stale element: nothing to unbundle
        const fields = block.fields.filter(f => f.type_field !== 'fixed');
        const fieldElements = fields.map(f => new stic_AwfLayoutElement({
          type: 'field',
          ref_id: block.id,
          field_name: f.name,
        }));
        section.elements.splice(currentIndex, 1, ...fieldElements);
      },

      // Re-groups every field element of a block (wherever it is placed) back into
      // a single block element, at the position of its first fragment
      bundleFields(element) {
        if (!element || element.type !== 'field') return;
        const block = this.getDataBlock(element);
        if (!block) return;
        // I2/I3: bundling is a layout move too — the same policy that governs
        // the move dropdowns decides whether the scattered fragments may be
        // consolidated at the first one's section.
        if (!stic_AwfMovePolicy.canBundle(block.id, this.sections, this.data_blocks)) return;

        const fragments = [];
        const collect = (sec) => {
          sec.elements.forEach(el => {
            if (el.type === 'section') { collect(el); return; }
            if (el.type === 'field' && el.ref_id === block.id) fragments.push({ sec, el });
          });
        };
        this.sections.forEach(collect);
        if (fragments.length === 0) return;

        // A group head's whole element belongs in its structural host, not in
        // the section that happened to hold a misplaced fragment.
        const firstSection = stic_AwfMovePolicy.bundleDestination(block.id, this.sections, this.data_blocks) || fragments[0].sec;
        const firstIndex = firstSection.elements.indexOf(fragments[0].el);

        // Remove every fragment, then insert the block element at the first position
        fragments.forEach(({ sec, el }) => {
          const i = sec.elements.indexOf(el);
          if (i >= 0) sec.elements.splice(i, 1);
        });
        // Only insert a whole block element if the block does not already have one
        // anywhere in the layout (otherwise there would be duplicates)
        if (!this.layoutHasBlockElement(block.id)) {
          firstSection.elements.splice(Math.min(firstIndex, firstSection.elements.length), 0, new stic_AwfLayoutElement({ type: 'datablock', ref_id: block.id }));
        }
      },

      // True when the layout already holds a whole block element for the block
      layoutHasBlockElement(blockId) {
        const check = (sec) => sec.elements.some(el =>
          (el.type === 'datablock' && el.ref_id === blockId) || (el.type === 'section' && check(el)));
        return this.sections.some(check);
      },

      // Current position of an element inside a section (by identity)
      elementIndexIn(section, element) {
        return section.elements.findIndex(el => el.id === element.id);
      },

      // Move up/down by element identity (the captured index in the card's x-data
      // may be stale after the section's elements changed)
      moveElementUp(section, element) {
        const i = this.elementIndexIn(section, element);
        if (i <= 0) return;
        section.elements.splice(i, 1);
        section.elements.splice(i - 1, 0, element);
      },

      moveElementDown(section, element) {
        const i = this.elementIndexIn(section, element);
        if (i < 0 || i >= section.elements.length - 1) return;
        section.elements.splice(i, 1);
        section.elements.splice(i + 1, 0, element);
      },

      moveElementToSection(element, fromSectionId, toSectionId) {
        if (!toSectionId || fromSectionId === toSectionId) return;

        const fromSection = this.findSectionById(fromSectionId);
        const toSection = this.findSectionById(toSectionId);
        if (!fromSection || !toSection) return;

        // Enforce the same rule the dropdown used; the target is final.
        if (!this.getMoveTargets(element, fromSection).some(s => s.id === toSection.id)) return;
        const dest = stic_AwfMovePolicy.resolved(toSection, this.sections);
        fromSection.elements = fromSection.elements.filter(el => el.id !== element.id);
        dest.elements.push(element);
      },

      resetTheme() {
        this.layout.theme = new stic_AwfTheme();
        this.layout.submit_button_text = utils.translate('LBL_THEME_SUBMIT_BUTTON_TEXT_VALUE');
        this.layout.closed_form_title = utils.translate('LBL_THEME_CLOSED_FORM_TITLE_VALUE');
        this.layout.closed_form_text = utils.translate('LBL_THEME_CLOSED_FORM_TEXT_VALUE');
        this.layout.processed_form_title = utils.translate('LBL_THEME_PROCESSED_FORM_TITLE_VALUE');
        this.layout.processed_form_text = utils.translate('LBL_THEME_PROCESSED_FORM_TEXT_VALUE');
        this.layout.receipt_form_title = utils.translate('LBL_THEME_RECEIPT_FORM_TITLE_VALUE');
        this.layout.receipt_form_text = utils.translate('LBL_THEME_RECEIPT_FORM_TEXT_VALUE');
        this.layout.custom_css = '';
        this.layout.custom_js = '';
      }
    }
  }
}

/**
 * Alpine component for the Step 5 of the Wizard: Code Generation and Publication
 */
class WizardStep5 {
  static mainStep5xData() {
    return {
      get bean() { return window.alpineComponent.bean; },
      
      tab: 'link', // Active tab
      generatedHtml: utils.translate('LBL_CODE_GENERATING'),
      get isPublic() { return this.bean.status=='public'; }, 
      
      get publicUrl() {
        const baseUrl = window.location.origin + window.location.pathname;
        return `${baseUrl}?entryPoint=stic_AWF_renderForm&id=${this.bean.id}`;
      },

      get previewUrl() {
        return `index.php?module=stic_AWF_Forms&action=renderPreviewForm&record=${this.bean.id}`;
      },

      get iframeCode() {
        return `<iframe src="${this.publicUrl}" width="100%" height="800" frameborder="0" style="border:0; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></iframe>`;
      },

      init() {
        this.loadGeneratedHtml();
      },

      async loadGeneratedHtml() {
        this.generatedHtml = utils.translate('LBL_CODE_LOADING');
          
        try {
          const response = await fetch("index.php?module=stic_AWF_Forms&action=renderForm&record=" + this.bean.id);
          if (response.ok) {
            this.generatedHtml = await response.text();
          } else {
            this.generatedHtml = utils.translate('LBL_CODE_GENERATING_ERROR');
          }
        } catch (e) {
          console.error(e);
          this.generatedHtml = utils.translate('LBL_CODE_LOADING_ERROR');
        }
      },

      copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
          alert(utils.translate('LBL_COPY_TO_CLIPBOARD_DONE')); 
        });
      },

      downloadHtml() {
        const element = document.createElement('a');
        const file = new Blob([this.generatedHtml], {type: 'text/html'});
        element.href = URL.createObjectURL(file);
        element.download = `form-${this.bean.id}.html`;
        document.body.appendChild(element);
        element.click();
        document.body.removeChild(element);
      }
    };
  }
}
