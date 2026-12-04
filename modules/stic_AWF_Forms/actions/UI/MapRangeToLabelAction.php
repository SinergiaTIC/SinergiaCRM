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
 * range ("min-max: Label") and writes it to a target field. The
 * interpretation runs live in the browser on every change of the score field
 * (requires JavaScript).
 *
 * Keep it simple: one baremo per action. When several normative tables are
 * needed (e.g. one per age range), add one action per baremo (each one
 * writing to its own target field).
 */
class MapRangeToLabelAction extends UITargetFieldActionDefinition
{
    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_MAP_RANGE_TO_LABEL_ACTION';
    }

    /**
     * Custom parameters of the action (displayed before the common target parameters).
     */
    protected function getCustomParameters(): array
    {
        // 1. Field that contains the score to interpret. The list is NOT
        // restricted to numeric data types on purpose: dropdowns and radios
        // whose options define scores (data-score) must also be selectable
        // (the AWF API resolves their score like any other field).
        $paramScoreField = new ActionParameterDefinition();
        $paramScoreField->name = 'score_field';
        $paramScoreField->text = $this->translate('SCORE_FIELD_TEXT');
        $paramScoreField->description = $this->translate('SCORE_FIELD_DESC');
        $paramScoreField->type = ActionParameterType::FIELD;
        $paramScoreField->supportedDataTypes = [];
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

        return [
            $paramScoreField,
            $paramRanges,
        ];
    }

    /**
     * Data types supported by the target field: text fields (labels), text
     * areas and numeric fields (dropdowns/radios admit both internal values
     * and visible texts).
     * @return ActionDataType[]
     */
    protected function getTargetSupportedDataTypes(): array
    {
        return [ActionDataType::TEXT, ActionDataType::TEXTAREA, ActionDataType::INTEGER, ActionDataType::FLOAT];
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
        [$targetField, $readonlyTarget] = $this->extractTargetConfig($params);

        $scoreField = '';
        $rangesRaw = '';

        foreach ($params as $p) {
            switch ($p->name) {
                case 'score_field':
                    $scoreField = (string)$p->value;
                    break;
                case 'ranges':
                    $rangesRaw = (string)$p->value;
                    break;
            }
        }

        if (empty($scoreField) || empty($targetField) || $scoreField === $targetField || trim($rangesRaw) === '') {
            return [];
        }

        $customJsBody = <<<JS
    // Parses the baremo ranges ("min-max: Label" entries, also open ranges
    // like ">60" and single values like "100"), in declared order.
    function parseRanges(raw) {
        var ranges = [];
        String(raw || '').split(/[\\r\\n|]+/).forEach(function(line) {
            line = line.trim();
            if (line === '' || line.indexOf(':') === -1) return;
            var colon = line.indexOf(':');
            var key = line.substring(0, colon).trim().replace(/\\s+/g, '');
            var label = line.substring(colon + 1).trim();
            if (key === '' || label === '') return;

            var open = key.match(/^(>=|<=|>|<)(-?\\d+(?:\\.\\d+)?)$/);
            if (open) {
                var v = parseFloat(open[2]);
                if (open[1] === '>=' || open[1] === '>') ranges.push({ min: v, minInclusive: open[1] !== '>', max: null, maxInclusive: true, label: label });
                else ranges.push({ min: null, minInclusive: true, max: v, maxInclusive: open[1] !== '<', label: label });
                return;
            }
            var closed = key.match(/^(-?\\d+(?:\\.\\d+)?)-(-?\\d+(?:\\.\\d+)?)$/);
            if (closed) {
                var min = parseFloat(closed[1]);
                var max = parseFloat(closed[2]);
                if (min > max) { var swap = min; min = max; max = swap; }
                ranges.push({ min: min, minInclusive: true, max: max, maxInclusive: true, label: label });
                return;
            }
            var single = key.match(/^(-?\\d+(?:\\.\\d+)?)$/);
            if (single) {
                var val = parseFloat(single[1]);
                ranges.push({ min: val, minInclusive: true, max: val, maxInclusive: true, label: label });
            }
        });
        return ranges;
    }

    // Parsed once at load: the ranges do not change while the form is open
    var parsedRanges = parseRanges(CFG.ranges);

    // Recalculates the interpretation label
    function recalculate(scope) {
        if (initializing) { recordScope(scope); return; }
        if (updating) return;
        var target = scope || api;
        var score = getScore(target, CFG.scoreField);
        if (score === null) {
            clearTarget(target, CFG.targetField);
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

        if (label === '') {
            clearTarget(target, CFG.targetField);
            return;
        }
        updating = true;
        try { target.setValue(CFG.targetField, label); } finally { updating = false; }
    }

    // The onChange callback signature is (value, scope): forward only the scope
    api.onChange(CFG.scoreField, function(value, scope) { recalculate(scope); }, { immediate: true });
    initializing = false;

    // Initial calculation
    runInitial(recalculate);
JS;

        return $this->buildTargetScript($formId, $targetField, $readonlyTarget, [
            'scoreField' => $scoreField,
            'ranges' => $rangesRaw,
        ], $customJsBody);
    }
}
