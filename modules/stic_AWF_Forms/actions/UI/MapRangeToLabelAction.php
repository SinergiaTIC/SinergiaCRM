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
 * MapRangeToLabelAction
 *
 * UI action that interprets a scale result (score) with a normative table
 * ("baremo"): reads the score field, finds the label of the first matching
 * range ("min-max: Label") and writes it to a target label field. The
 * interpretation runs live in the browser on every change of the score field
 * (requires JavaScript).
 *
 * Keep it simple: one baremo per action. When several normative tables are
 * needed (e.g. one per age range), add one action per baremo (each one
 * writing to its own target label field).
 */
class MapRangeToLabelAction extends UIActionDefinition
{
    /** @var string[] Numeric action data types allowed for the target field */
    private const NUMERIC_TYPES = ['integer', 'float'];

    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_MAP_RANGE_TO_LABEL_ACTION';
    }

    /**
     * Defines the parameters that will be displayed in the wizard.
     */
    public function getParameters(): array
    {
        // 1. Field that contains the score to interpret
        $paramScoreField = new ActionParameterDefinition();
        $paramScoreField->name = 'score_field';
        $paramScoreField->text = $this->translate('SCORE_FIELD_TEXT');
        $paramScoreField->description = $this->translate('SCORE_FIELD_DESC');
        $paramScoreField->type = ActionParameterType::FIELD;
        $paramScoreField->supportedDataTypes = [ActionDataType::INTEGER, ActionDataType::FLOAT];
        $paramScoreField->required = true;

        // 2. Ranges of the baremo
        $paramRanges = new ActionParameterDefinition();
        $paramRanges->name = 'ranges';
        $paramRanges->text = $this->translate('RANGES_TEXT');
        $paramRanges->description = $this->translate('RANGES_DESC');
        $paramRanges->type = ActionParameterType::VALUE;
        $paramRanges->dataType = ActionDataType::TEXTAREA;
        $paramRanges->required = true;
        $paramRanges->colSize = 'col-12';

        // 3. Target field where the interpretation label is written
        $paramTargetLabel = new ActionParameterDefinition();
        $paramTargetLabel->name = 'target_label_field';
        $paramTargetLabel->text = $this->translate('TARGET_LABEL_FIELD_TEXT');
        $paramTargetLabel->description = $this->translate('TARGET_LABEL_FIELD_DESC');
        $paramTargetLabel->type = ActionParameterType::FIELD;
        $paramTargetLabel->supportedDataTypes = [ActionDataType::TEXT, ActionDataType::TEXTAREA];

        $paramTargetLabel->required = true;

        return [
            $paramScoreField,
            $paramRanges,
            $paramTargetLabel,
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
        $scoreField = '';
        $targetLabelField = '';
        $rangesRaw = '';

        foreach ($params as $p) {
            switch ($p->name) {
                case 'score_field':
                    $scoreField = (string)$p->value;
                    break;
                case 'target_label_field':
                    $targetLabelField = (string)$p->value;
                    break;
                case 'ranges':
                    $rangesRaw = (string)$p->value;
                    break;
            }
        }

        if (empty($scoreField) || empty($targetLabelField) || $scoreField === $targetLabelField || trim($rangesRaw) === '') {
            return [];
        }

        $jsConfig = json_encode([
            'formId' => $formId,
            'scoreField' => $scoreField,
            'targetLabelField' => $targetLabelField,
            'ranges' => $rangesRaw,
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

    // Empties the target label field when it still holds a value, so a cleared
    // score never leaves a stale label behind
    function clearTarget(target, key) {
        var current = target.getValue(key);
        if (current !== null && current !== undefined && current !== '') {
            updating = true;
            try { target.setValue(key, ''); } finally { updating = false; }
        }
    }

    // Parses the baremo ranges ("min-max: Label" entries, also open ranges
    // like ">60" and single values like "100"), in declared order. The open
    // operators are strict (">60" does not include 60).
    function parseRanges(raw) {
        var ranges = [];
        String(raw || '').split(/[\\r\\n|]+/).forEach(function(line) {
            line = line.trim();
            if (line === '' || line.indexOf(':') === -1) return;
            var colon = line.indexOf(':');
            var key = line.substring(0, colon).trim().replace(/\s+/g, '');
            var label = line.substring(colon + 1).trim();
            if (key === '' || label === '') return;

            var open = key.match(/^(>=|<=|>|<)(-?\d+(?:\.\d+)?)$/);
            if (open) {
                var v = parseFloat(open[2]);
                if (open[1] === '>=' || open[1] === '>') ranges.push({ min: v, minInclusive: open[1] !== '>', max: null, maxInclusive: true, label: label });
                else ranges.push({ min: null, minInclusive: true, max: v, maxInclusive: open[1] !== '<', label: label });
                return;
            }
            var closed = key.match(/^(-?\d+(?:\.\d+)?)-(-?\d+(?:\.\d+)?)$/);
            if (closed) {
                var min = parseFloat(closed[1]);
                var max = parseFloat(closed[2]);
                if (min > max) { var swap = min; min = max; max = swap; }
                ranges.push({ min: min, minInclusive: true, max: max, maxInclusive: true, label: label });
                return;
            }
            var single = key.match(/^(-?\d+(?:\.\d+)?)$/);
            if (single) {
                var val = parseFloat(single[1]);
                ranges.push({ min: val, minInclusive: true, max: val, maxInclusive: true, label: label });
            }
        });
        return ranges;
    }

    // Parsed once at load: the ranges do not change while the form is open
    var parsedRanges = parseRanges(CFG.ranges);

    // Recalculates the interpretation label, scoped to the changed instance
    // (scope) or globally. Calls received during the initial batch are only
    // recorded. The label is empty when no range matches the score.
    function recalculate(scope) {
        if (initializing) { recordScope(scope); return; }
        if (updating) return;
        var target = scope || api;
        var score = getScore(target, CFG.scoreField);
        if (score === null) {
            clearTarget(target, CFG.targetLabelField);
            return;
        }

        var label = '';
        for (var i = 0; i < parsedRanges.length; i++) {
            var r = parsedRanges[i];
            var minOk = (r.min === null) || (r.minInclusive ? score >= r.min : score > r.min);
            var maxOk = (r.max === null) || (r.maxInclusive ? score <= r.max : score < r.max);
            if (minOk && maxOk) {
                label = r.label;
                break;
            }
        }

        updating = true;
        try { target.setValue(CFG.targetLabelField, label); } finally { updating = false; }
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
    api.onChange(CFG.scoreField, function(value, scope) { recalculate(scope); }, { immediate: true });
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
