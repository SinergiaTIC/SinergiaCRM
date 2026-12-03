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

include_once "modules/stic_AWF_Forms/actions/coreActions.php";

/**
 * CalculateFieldsAction
 *
 * UI action that applies a single operation (sum, average, product, minimum,
 * maximum or count of answered items) to a set of form fields and writes the
 * result to a numeric target field. The calculation runs live in the browser
 * on every change of the source fields (requires JavaScript).
 *
 * More complex calculations can be built by chaining several of these actions
 * (each one writes its result to an intermediate field the next one can use as
 * a source), together with the ApplyConstantOperationAction (operation between a
 * field and a scalar number). For the interpretation of the result (baremos)
 * use the MapRangeToLabelAction.
 */
class CalculateFieldsAction extends UIActionDefinition
{
    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_CALCULATE_FIELDS_ACTION';
    }

    /**
     * Defines the parameters that will be displayed in the wizard.
     */
    public function getParameters(): array
    {
        // 1. Operation to apply
        $paramOperation = new ActionParameterDefinition();
        $paramOperation->name = 'operation';
        $paramOperation->text = $this->translate('OPERATION_TEXT');
        $paramOperation->description = $this->translate('OPERATION_DESC');
        $paramOperation->type = ActionParameterType::VALUE;
        $paramOperation->dataType = ActionDataType::SELECT;
        $paramOperation->defaultValue = 'sum';
        $paramOperation->options = [
            new ActionParameterOption('sum', $this->translate('OPERATION_OPTION_SUM')),
            new ActionParameterOption('average', $this->translate('OPERATION_OPTION_AVERAGE')),
            new ActionParameterOption('product', $this->translate('OPERATION_OPTION_PRODUCT')),
            new ActionParameterOption('min', $this->translate('OPERATION_OPTION_MIN')),
            new ActionParameterOption('max', $this->translate('OPERATION_OPTION_MAX')),
            new ActionParameterOption('count', $this->translate('OPERATION_OPTION_COUNT')),
        ];
        $paramOperation->required = true;

        // 2. Operands: list of source fields (numeric fields and fields whose options define scores, e.g. dropdowns/radios, are allowed) (multiple selection; numeric fields and
        // fields whose options define scores, e.g. dropdowns/radios, are allowed)
        $paramSources = new ActionParameterDefinition();
        $paramSources->name = 'source_fields';
        $paramSources->text = $this->translate('SOURCE_FIELDS_TEXT');
        $paramSources->description = $this->translate('SOURCE_FIELDS_DESC');
        $paramSources->type = ActionParameterType::FIELD_LIST;
        $paramSources->required = true;

        // 3. Numeric result field (target field)
        $paramTarget = new ActionParameterDefinition();
        $paramTarget->name = 'target_field';
        $paramTarget->text = $this->translate('TARGET_FIELD_TEXT');
        $paramTarget->description = $this->translate('TARGET_FIELD_DESC');
        $paramTarget->type = ActionParameterType::FIELD;
        $paramTarget->supportedDataTypes = [ActionDataType::INTEGER, ActionDataType::FLOAT];
        $paramTarget->required = true;

        // 4. Rounding decimals
        $paramDecimals = new ActionParameterDefinition();
        $paramDecimals->name = 'decimals';
        $paramDecimals->text = $this->translate('DECIMALS_TEXT');
        $paramDecimals->description = $this->translate('DECIMALS_DESC');
        $paramDecimals->type = ActionParameterType::VALUE;
        $paramDecimals->dataType = ActionDataType::INTEGER;
        $paramDecimals->defaultValue = '2';
        $paramDecimals->required = false;

        return [
            $paramOperation,
            $paramSources,
            $paramTarget,
            $paramDecimals,
        ];
    }

    /**
     * Returns the assets (CSS/JS) that should be injected into the frontend for this action.
     *
     * @param array $params Action parameters (unresolved)
     * @param FormConfig|null $formConfig Form configuration (if applicable)
     * @param string $formId Form ID (if applicable)
     * @return array Structure: ['script' => ['...'], 'css' => [], 'html' => []]
     */
    public function getFrontendAssets(array $params, ?FormConfig $formConfig = null, string $formId = ''): array
    {
        $targetField = '';
        $sourceFields = [];
        $operation = 'sum';
        $decimals = 2;

        foreach ($params as $p) {
            switch ($p->name) {
                case 'target_field':
                    $targetField = (string)$p->value;
                    break;
                case 'source_fields':
                    $sourceFields = is_array($p->value) ? $p->value : explode(',', (string)$p->value);
                    break;
                case 'operation':
                    $operation = (string)($p->value ?: 'sum');
                    break;
                case 'decimals':
                    $decimals = ($p->value !== null && $p->value !== '') ? (int)$p->value : 2;
                    break;
            }
        }

        $sourceFields = array_values(array_filter(array_map('trim', $sourceFields), fn($f) => !empty($f) && $f !== $targetField));
        if (empty($targetField) || empty($sourceFields)) {
            return [];
        }

        $jsConfig = json_encode([
            'formId' => $formId,
            'targetField' => $targetField,
            'sourceFields' => $sourceFields,
            'operation' => $operation,
            'decimals' => $decimals,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        $script = <<<JS
document.addEventListener('DOMContentLoaded', function() {
    var CFG = {$jsConfig};

    // Documented global API: AWF.for() returns the form-bound API instance
    var api = (window.AWF && typeof window.AWF.for === 'function') ? window.AWF.for(CFG.formId) : null;
    if (!api || !api.form) return;

    var updating = false;
    var initializing = true;
    var initialScopes = [];   // one {card, scope} per scope seen at load time

    // Score a field contributes to the scale: the score of the selected
    // option(s) when the options define one (AWF resolves it as number, array
    // of numbers or null), otherwise its plain numeric value
    function getScore(target, key) {
        var score = target.getAttribute(key, 'score');
        if (score !== null && score !== undefined) {
            var value = Array.isArray(score) ? sumScores(score) : score;
            if (value !== null) return value;
        }
        return numberOrNull(target.getValue(key));
    }

    // Sum of the numeric values of a list, ignoring empty and non-numeric
    // entries (null when there is none)
    function sumScores(values) {
        var total = null;
        values.forEach(function(v) {
            var n = numberOrNull(v);
            if (n !== null) total = (total === null ? 0 : total) + n;
        });
        return total;
    }

    // Numeric value of a raw value: a checked checkbox counts as 1 (an
    // unchecked one is an unanswered item, null); non-numerics count as null
    function numberOrNull(value) {
        if (typeof value === 'boolean') return value ? 1 : null;
        if (Array.isArray(value)) return sumScores(value);
        if (value === null || value === undefined || value === '') return null;
        var n = parseFloat(value);
        return isNaN(n) ? null : n;
    }

    // Empties the target field when it still holds a value, so a cleared
    // source never leaves a stale result behind
    function clearTarget(target, key) {
        var current = target.getValue(key);
        if (current !== null && current !== undefined && current !== '') {
            updating = true;
            try { target.setValue(key, ''); } finally { updating = false; }
        }
    }

    // Result of the operation over the scores (null when no field has a value)
    function computeResult(values) {
        var present = values.filter(function(v) { return v !== null; });
        if (present.length === 0) return null;
        switch (CFG.operation) {
            case 'sum': return present.reduce(function(a, b) { return a + b; }, 0);
            case 'average': return present.reduce(function(a, b) { return a + b; }, 0) / present.length;
            case 'product': return present.reduce(function(a, b) { return a * b; }, 1);
            case 'min': return Math.min.apply(null, present);
            case 'max': return Math.max.apply(null, present);
            case 'count': return present.length;
            default: return null;
        }
    }

    // Recalculates the target field, scoped to the changed instance (scope)
    // or globally. Calls received during the initial batch are only recorded.
    function recalculate(scope) {
        if (initializing) { recordScope(scope); return; }
        if (updating) return;
        var target = scope || api;
        var result = computeResult(CFG.sourceFields.map(function(key) { return getScore(target, key); }));
        if (result === null || isNaN(result)) {
            clearTarget(target, CFG.targetField);
            return;
        }
        result = Number(result.toFixed(CFG.decimals));

        updating = true;
        try { target.setValue(CFG.targetField, result); } finally { updating = false; }
    }

    // Records a scope seen at load time, deduplicated by instance card. The
    // immediate callbacks fire synchronously at registration, once per source
    // field and per instance: recording them lets the calculation run once per
    // scope instead of once per listener.
    function recordScope(scope) {
        var card = (scope && scope.card) ? scope.card : null;
        for (var i = 0; i < initialScopes.length; i++) {
            if (initialScopes[i].card === card) { initialScopes[i].scope = scope; return; }
        }
        initialScopes.push({ card: card, scope: scope });
    }

    CFG.sourceFields.forEach(function(key) {
        // The onChange callback signature is (value, scope): forward only the scope
        api.onChange(key, function(value, scope) { recalculate(scope); }, { immediate: true });
    });
    initializing = false;

    // Initial calculation: once per scope recorded at load (per repeatable
    // instance, or the global scope for scalar forms). The global pass only
    // runs as a fallback, so it never overwrites repeatable instances with
    // the first instance's result.
    if (initialScopes.length === 0) {
        recalculate(null);
    } else {
        for (var s = 0; s < initialScopes.length; s++) {
            recalculate(initialScopes[s].scope);
        }
    }
});
JS;

        return ['script' => [$script]];
    }
}
