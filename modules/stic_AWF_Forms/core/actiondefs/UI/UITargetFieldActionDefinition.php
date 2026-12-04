<?php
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
// Prevents directly accessing this file from a web browser
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * Base class for UI actions that WRITE their result into a target form field.
 *
 * It automates the definition of the parameters common to these actions (the
 * target field and the "readonly" lock of that field) and provides the shared
 * frontend JS skeleton, so that concrete actions only define their custom
 * parameters and their calculation body (avoiding code triplication between
 * actions).
 */
abstract class UITargetFieldActionDefinition extends UIActionDefinition
{
    /** Placeholder in the JS skeleton where the CFG configuration object is injected */
    private const CFG_PLACEHOLDER = '__AWF_CFG__';

    /** Placeholder in the JS skeleton where the custom JS body of the action is injected */
    private const CUSTOM_BODY_PLACEHOLDER = '__AWF_CUSTOM_BODY__';

    // === Common parameter definition ===

    /**
     * (Optional) Override to change the name of the parameter that contains the target field.
     * @return string
     */
    protected function getTargetParameterName(): string {
        return 'target_field';
    }

    /**
     * (Optional) Override to define the text (label) of the target field parameter.
     * By default it delegates to the action-specific label (LBL_<BASE>_TARGET_FIELD_TEXT)
     * when it exists, otherwise it falls back to the shared label of this base class.
     * @return string
     */
    protected function getTargetParameterText(): string {
        // When the specific label is missing, translate() returns the key itself:
        // fall back to the shared label of this base class in that case. Note
        // that baseLabel already includes the 'LBL_' prefix.
        $specific = $this->translate('TARGET_FIELD_TEXT');
        if ($specific !== '' && $specific !== $this->baseLabel . '_TARGET_FIELD_TEXT') {
            return $specific;
        }
        return translate('LBL_UI_ACTION_TARGET_FIELD_TEXT', 'stic_AWF_Forms');
    }

    /**
     * (Optional) Override to define the description (help text) of the target field parameter.
     * By default it delegates to the action-specific label (LBL_<BASE>_TARGET_FIELD_DESC)
     * when it exists, otherwise it falls back to the shared label of this base class.
     * @return string
     */
    protected function getTargetParameterDescription(): string {
        $specific = $this->translate('TARGET_FIELD_DESC');
        if ($specific !== '' && $specific !== $this->baseLabel . '_TARGET_FIELD_DESC') {
            return $specific;
        }
        return translate('LBL_UI_ACTION_TARGET_FIELD_DESC', 'stic_AWF_Forms');
    }

    /**
     * (Optional) Override to restrict the data types of the fields the target parameter can point to.
     * @return ActionDataType[]
     */
    protected function getTargetSupportedDataTypes(): array {
        return [ActionDataType::INTEGER, ActionDataType::FLOAT, ActionDataType::TEXT];
    }

    /**
     * (Optional) Override to define the custom parameters of the action.
     * They are displayed BEFORE the common target parameters.
     * @return ActionParameterDefinition[]
     */
    protected abstract function getCustomParameters(): array;

    /**
     * Returns the parameters defined for the action: the custom parameters of
     * the child action first, then the common target field parameter and the
     * common "readonly_target" parameter.
     * @return ActionParameterDefinition[]
     */
    final public function getParameters(): array
    {
        // Custom parameters of the child action
        $customParams = $this->getCustomParameters();

        // Target field where the result is written
        $paramTarget = new ActionParameterDefinition();
        $paramTarget->name = $this->getTargetParameterName();
        $paramTarget->text = $this->getTargetParameterText();
        $paramTarget->description = $this->getTargetParameterDescription();
        $paramTarget->type = ActionParameterType::FIELD;
        $paramTarget->supportedDataTypes = $this->getTargetSupportedDataTypes();
        $paramTarget->required = true;

        // Lock of the target field (readonly): a calculated field the user
        // cannot edit. Unchecking it lets the user modify the result manually.
        $paramReadonly = new ActionParameterDefinition();
        $paramReadonly->name = 'readonly_target';
        $paramReadonly->text = translate('LBL_UI_ACTION_READONLY_TARGET_TEXT', 'stic_AWF_Forms');
        $paramReadonly->description = translate('LBL_UI_ACTION_READONLY_TARGET_DESC', 'stic_AWF_Forms');
        $paramReadonly->type = ActionParameterType::VALUE;
        $paramReadonly->dataType = ActionDataType::BOOLEAN;
        $paramReadonly->defaultValue = '1';
        $paramReadonly->required = false;

        return array_merge($customParams, [$paramTarget, $paramReadonly]);
    }

    // === Common helpers ===

    /**
     * Extracts the common target configuration from the resolved parameters of
     * a form action.
     * @param FormActionParameter[] $params Action parameters (unresolved)
     * @return array [0] => string Canonical key of the target field ("Block.field"),
     *               [1] => bool Whether the target field must be locked (readonly)
     */
    protected function extractTargetConfig(array $params): array
    {
        $targetField = '';
        $readonlyTarget = true; // Default value of the 'readonly_target' parameter
        $targetParamName = $this->getTargetParameterName();

        foreach ($params as $p) {
            if ($p->name === $targetParamName) {
                $targetField = (string)$p->value;
            } elseif ($p->name === 'readonly_target') {
                // The wizard stores the checkbox as a JSON boolean ('1'/''
                // once coerced to string, but also accept 'true'/'false')
                $readonlyTarget = filter_var($p->value, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return [$targetField, $readonlyTarget];
    }

    /**
     * Returns the CRM data type ('int', 'varchar', 'enum', ...) of the form field
     * addressed by a canonical key ("Block.field" / "_detached.Block.field"),
     * or null when the form configuration is not available or the key is not found.
     * @param ?FormConfig $formConfig Form configuration (if applicable)
     * @param string $targetField Canonical key of the field
     * @return ?string
     */
    protected function getTargetFieldType(?FormConfig $formConfig, string $targetField): ?string
    {
        if ($formConfig === null || $targetField === '') {
            return null;
        }
        foreach ($formConfig->data_blocks as $block) {
            foreach ($block->fields as $field) {
                if ($field->getKey() === $targetField) {
                    return $field->type;
                }
            }
        }
        return null;
    }

    /**
     * Generates the shared frontend JS skeleton of these actions.
     *
     * The skeleton resolves the form API and provides only the calculation
     * helpers shared by the actions (score reading, target clearing, scope
     * recording for repeatable instances) and injects the custom JS body of
     * the action (its calculation logic and listeners). Everything that can be
     * done with the AWF client API is delegated to it instead of duplicated:
     * - writing into the target field is done through the scoped API objects,
     *   whose setValue resolves select/radio options by internal value or by
     *   visible text (see setValueOn in the AWF client API);
     * - the readonly lock of the target field is delegated to
     *   AWF.setReadonly(), which implements a "readonly" that also works on
     *   select/radio/checkbox and re-applies itself to new instance rows.
     *
     * The skeleton is a NOWDOC with placeholders (instead of an interpolating
     * heredoc) so the JS escape sequences (regexes, '\\$1' replacements, ...)
     * stay byte-exact no matter how the code evolves.
     *
     * @param string $formId Form ID
     * @param string $targetField Canonical key of the target field
     * @param bool $readonlyTarget Whether the target field must be locked (readonly)
     * @param array $extraConfig Additional CFG entries of the action (merged after the common ones)
     * @param string $customJsBody Action-specific JS body (calculation logic + listeners)
     * @return array Structure: ['script' => [$script], 'css' => [], 'html' => []]
     */
    protected function buildTargetScript(string $formId, string $targetField, bool $readonlyTarget, array $extraConfig, string $customJsBody): array
    {
        $jsConfig = json_encode(array_merge([
            'formId' => $formId,
            'targetField' => $targetField,
            'readonlyTarget' => $readonlyTarget,
        ], $extraConfig), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        $skeleton = <<<'JS'
document.addEventListener('DOMContentLoaded', function() {
    var CFG = __AWF_CFG__;

    // Documented global API: AWF.for() returns the form-bound API instance
    var api = (window.AWF && typeof window.AWF.for === 'function') ? window.AWF.for(CFG.formId) : null;
    if (!api || !api.form) return;

    var updating = false;
    var initializing = true;
    var initialScopes = [];

    function getScore(target, key) {
        var score = target.getAttribute(key, 'score');
        if (score !== null && score !== undefined) {
            var value = Array.isArray(score) ? sumScores(score) : score;
            if (value !== null) return value;
        }
        return numberOrNull(target.getValue(key));
    }

    // Sum of the numeric values of a list
    function sumScores(values) {
        var total = null;
        values.forEach(function(v) {
            var n = numberOrNull(v);
            if (n !== null) total = (total === null ? 0 : total) + n;
        });
        return total;
    }

    // Numeric value of a raw value
    function numberOrNull(value) {
        if (typeof value === 'boolean') return value ? 1 : null;
        if (Array.isArray(value)) return sumScores(value);
        if (value === null || value === undefined || value === '') return null;
        var n = parseFloat(value);
        return isNaN(n) ? null : n;
    }

    // Empties the target field when it still holds a value
    function clearTarget(target, key) {
        var current = target.getValue(key);
        if (current !== null && current !== undefined && current !== '') {
            updating = true;
            try { target.setValue(key, ''); } finally { updating = false; }
        }
    }

    // Records a scope seen at load time
    function recordScope(scope) {
        var card = (scope && scope.card) ? scope.card : null;
        for (var i = 0; i < initialScopes.length; i++) {
            if (initialScopes[i].card === card) { initialScopes[i].scope = scope; return; }
        }
        initialScopes.push({ card: card, scope: scope });
    }

    // Initial calculation: once per scope recorded at load (per repeatable instance, or the global
    function runInitial(recalculate) {
        if (initialScopes.length === 0) {
            recalculate(null);
        } else {
            for (var s = 0; s < initialScopes.length; s++) {
                recalculate(initialScopes[s].scope);
            }
        }
    }

    // Locks the target field for the user when configured
    api.setReadonly(CFG.targetField, CFG.readonlyTarget);

__AWF_CUSTOM_BODY__
});
JS;

        $script = str_replace(
            [self::CFG_PLACEHOLDER, self::CUSTOM_BODY_PLACEHOLDER],
            [$jsConfig, $customJsBody],
            $skeleton
        );

        return ['script' => [$script]];
    }
}
