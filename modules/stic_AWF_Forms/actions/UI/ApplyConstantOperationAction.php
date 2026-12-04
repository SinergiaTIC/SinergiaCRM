<?php
/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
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
// Prevents directly accessing this file from a web browser
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

include_once "modules/stic_AWF_Forms/actions/coreActions.php";

/**
 * ApplyConstantOperationAction
 *
 * UI action that applies ONE arithmetic operation (addition, subtraction,
 * multiplication or division) between a single form field and a scalar
 * number, and writes the result to a numeric target field. The calculation
 * runs live in the browser on every change of the source field (requires
 * JavaScript).
 *
 * Complex calculations can be built by chaining several actions: this one
 * operates on the result written by a CalculateFieldsAction (or by another
 * instance of this action). For the interpretation of the result (baremos) use
 * the MapRangeToLabelAction.
 */
class ApplyConstantOperationAction extends UIActionDefinition
{
    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_APPLY_CONSTANT_OPERATION_ACTION';
    }

    /**
     * Defines the parameters that will be displayed in the wizard.
     */
    public function getParameters(): array
    {
        // 1. Operation between the field and the scalar
        $paramOperation = new ActionParameterDefinition();
        $paramOperation->name = 'operation';
        $paramOperation->text = $this->translate('OPERATION_TEXT');
        $paramOperation->description = $this->translate('OPERATION_DESC');
        $paramOperation->type = ActionParameterType::VALUE;
        $paramOperation->dataType = ActionDataType::SELECT;
        $paramOperation->defaultValue = 'multiply';
        $paramOperation->options = [
            new ActionParameterOption('sum', $this->translate('OPERATION_OPTION_SUM')),
            new ActionParameterOption('subtract', $this->translate('OPERATION_OPTION_SUBTRACT')),
            new ActionParameterOption('multiply', $this->translate('OPERATION_OPTION_MULTIPLY')),
            new ActionParameterOption('divide', $this->translate('OPERATION_OPTION_DIVIDE')),
        ];
        $paramOperation->required = true;

        // 2. Operand: the source field
        $paramSource = new ActionParameterDefinition();
        $paramSource->name = 'source_field';
        $paramSource->text = $this->translate('SOURCE_FIELD_TEXT');
        $paramSource->description = $this->translate('SOURCE_FIELD_DESC');
        $paramSource->type = ActionParameterType::FIELD;
        $paramSource->required = true;

        // 3. Operand: the scalar number
        $paramScalar = new ActionParameterDefinition();
        $paramScalar->name = 'scalar';
        $paramScalar->text = $this->translate('SCALAR_TEXT');
        $paramScalar->description = $this->translate('SCALAR_DESC');
        $paramScalar->type = ActionParameterType::VALUE;
        $paramScalar->dataType = ActionDataType::FLOAT;
        $paramScalar->defaultValue = '1';
        $paramScalar->required = true;

        // 4. Numeric result field (target field)
        $paramTarget = new ActionParameterDefinition();
        $paramTarget->name = 'target_field';
        $paramTarget->text = $this->translate('TARGET_FIELD_TEXT');
        $paramTarget->description = $this->translate('TARGET_FIELD_DESC');
        $paramTarget->type = ActionParameterType::FIELD;
        $paramTarget->supportedDataTypes = [ActionDataType::INTEGER, ActionDataType::FLOAT];
        $paramTarget->required = true;

        // 5. Rounding decimals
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
            $paramSource,
            $paramScalar,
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
        $operation = 'multiply';
        $sourceField = '';
        $scalar = 1;
        $targetField = '';
        $decimals = 2;

        foreach ($params as $p) {
            switch ($p->name) {
                case 'operation':
                    $operation = (string)($p->value ?: 'multiply');
                    break;
                case 'source_field':
                    $sourceField = (string)$p->value;
                    break;
                case 'scalar':
                    $scalar = is_numeric($p->value) ? (float)$p->value : 1;
                    break;
                case 'target_field':
                    $targetField = (string)$p->value;
                    break;
                case 'decimals':
                    // '0' must be preserved as valid decimals (a plain falsy check would overwrite it with 2)
                    $decimals = ($p->value !== null && $p->value !== '') ? (int)$p->value : 2;
                    break;
            }
        }

        if (empty($targetField) || empty($sourceField) || $sourceField === $targetField) {
            return [];
        }

        $jsConfig = json_encode([
            'formId' => $formId,
            'operation' => $operation,
            'sourceField' => $sourceField,
            'scalar' => $scalar,
            'targetField' => $targetField,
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

    // Result of the operation between the source score and the scalar
    // (null on division by zero or unknown operation)
    function computeResult(sourceValue) {
        switch (CFG.operation) {
            case 'sum': return sourceValue + CFG.scalar;
            case 'subtract': return sourceValue - CFG.scalar;
            case 'multiply': return sourceValue * CFG.scalar;
            case 'divide': return CFG.scalar === 0 ? null : sourceValue / CFG.scalar;
            default: return null;
        }
    }

    // Recalculates the target field, scoped to the changed instance (scope)
    // or globally. Calls received during the initial batch are only recorded.
    function recalculate(scope) {
        if (initializing) { recordScope(scope); return; }
        if (updating) return;
        var target = scope || api;
        var sourceValue = getScore(target, CFG.sourceField);
        if (sourceValue === null) {
            clearTarget(target, CFG.targetField);
            return;
        }
        var result = computeResult(sourceValue);
        if (result === null || isNaN(result)) {
            clearTarget(target, CFG.targetField);
            return;
        }
        result = Number(result.toFixed(CFG.decimals));

        updating = true;
        try { target.setValue(CFG.targetField, result); } finally { updating = false; }
    }

    // Records a scope seen at load time, deduplicated by instance card. The
    // immediate callback fires synchronously at registration (once per
    // instance): recording it lets the calculation run once per scope.
    function recordScope(scope) {
        var card = (scope && scope.card) ? scope.card : null;
        for (var i = 0; i < initialScopes.length; i++) {
            if (initialScopes[i].card === card) { initialScopes[i].scope = scope; return; }
        }
        initialScopes.push({ card: card, scope: scope });
    }

    // The onChange callback signature is (value, scope): forward only the scope
    api.onChange(CFG.sourceField, function(value, scope) { recalculate(scope); }, { immediate: true });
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
