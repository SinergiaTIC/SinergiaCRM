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
 * CalculateAgeAction
 *
 * UI action that calculates the age in whole completed years from a birth date
 * field, either against the current date or against a fixed reference date,
 * and writes it to a target field. The calculation runs live in the browser on
 * every change of the birth date field (requires JavaScript).
 *
 * When the birth date is empty, invalid or later than the reference date, the
 * target field is cleared (no negative ages are written).
 */
class CalculateAgeAction extends UITargetFieldActionDefinition
{
    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_CALCULATE_AGE_ACTION';
    }

    /**
     * Custom parameters of the action (displayed before the common target parameters).
     */
    protected function getCustomParameters(): array
    {
        // 1. Birth date field
        $paramBirthDate = new ActionParameterDefinition();
        $paramBirthDate->name = 'birth_date_field';
        $paramBirthDate->text = $this->translate('BIRTH_DATE_FIELD_TEXT');
        $paramBirthDate->description = $this->translate('BIRTH_DATE_FIELD_DESC');
        $paramBirthDate->type = ActionParameterType::FIELD;
        $paramBirthDate->supportedDataTypes = [ActionDataType::DATE];
        $paramBirthDate->required = true;

        // 2. Reference date: the current date or a fixed date
        $paramReferenceDate = new ActionParameterDefinition();
        $paramReferenceDate->name = 'reference_date';
        $paramReferenceDate->text = $this->translate('REFERENCE_DATE_TEXT');
        $paramReferenceDate->description = $this->translate('REFERENCE_DATE_DESC');
        $paramReferenceDate->type = ActionParameterType::OPTION_SELECTOR;
        $paramReferenceDate->required = true;
        $paramReferenceDate->defaultValue = 'today';

        // Option: the current date (no value required)
        $optToday = new ActionSelectorOptionDefinition();
        $optToday->name = 'today';
        $optToday->text = $this->translate('OPT_TODAY_TEXT');
        $optToday->resolvedType = ActionParameterType::EMPTY;

        // Option: a specific date
        $optFixedDate = new ActionSelectorOptionDefinition();
        $optFixedDate->name = 'fixed_date';
        $optFixedDate->text = $this->translate('OPT_FIXED_DATE_TEXT');
        $optFixedDate->resolvedType = ActionParameterType::VALUE;
        $optFixedDate->resolvedDataType = ActionDataType::DATE;

        $paramReferenceDate->selectorOptions = [$optToday, $optFixedDate];

        return [
            $paramBirthDate,
            $paramReferenceDate,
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
        [$targetField, $readonlyTarget] = $this->extractTargetConfig($params);

        $birthDateField = '';
        $referenceDate = 'today';
        $referenceDateValue = '';

        foreach ($params as $p) {
            switch ($p->name) {
                case 'birth_date_field':
                    $birthDateField = (string)$p->value;
                    break;
                case 'reference_date':
                    // The selected option decides; its value only applies to 'fixed_date'
                    $referenceDate = ($p->selectedOption !== '') ? $p->selectedOption : 'today';
                    $referenceDateValue = (string)$p->value;
                    break;
            }
        }

        if (empty($birthDateField) || empty($targetField)) {
            return [];
        }

        // A specific reference date is required when 'fixed_date' is selected;
        // otherwise the browser current date is used
        $fixedReferenceDate = '';
        if ($referenceDate === 'fixed_date') {
            if (trim($referenceDateValue) === '') {
                return [];
            }
            $fixedReferenceDate = trim($referenceDateValue);
        }

        $customJsBody = <<<JS
    // Whole years completed between the birth date and the reference date
    function computeAge(birthRaw, refRaw) {
        var birth = parseLocalDate(birthRaw);
        var ref = (refRaw === '') ? startOfToday() : parseLocalDate(refRaw);
        if (birth === null || ref === null) return null;
        if (birth.getTime() > ref.getTime()) return null;

        var age = ref.getFullYear() - birth.getFullYear();
        var hadBirthday = (ref.getMonth() > birth.getMonth()) ||
                          (ref.getMonth() === birth.getMonth() && ref.getDate() >= birth.getDate());
        if (!hadBirthday) age = age - 1;
        return age;
    }

    // Parses 'YYYY-MM-DD' into a LOCAL date.
    function parseLocalDate(raw) {
        if (raw === null || raw === undefined || raw === '') return null;
        var m = String(raw).match(/^(\\d{4})-(\\d{2})-(\\d{2})/);
        if (!m) return null;
        var y = Number(m[1]);
        var mo = Number(m[2]);
        var d = Number(m[3]);
        if (mo < 1 || mo > 12 || d < 1 || d > 31) return null;
        var date = new Date(y, mo - 1, d);
        if (date.getFullYear() !== y || date.getMonth() !== mo - 1 || date.getDate() !== d) return null;
        return date;
    }

    // Today at midnight, local time
    function startOfToday() {
        var now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), now.getDate());
    }

    // Calculates the age in whole completed years and writes it into the target
    // field (null when the birth date is empty, invalid or in the future, so
    // AWF.runFieldAction clears the field: negative ages are never written).
    api.runFieldAction(CFG, {
        watch: [CFG.birthDateField],
        compute: function (target) {
            var birth = parseLocalDate(target.getValue(CFG.birthDateField));
            var ref = (CFG.referenceDate === '') ? startOfToday() : parseLocalDate(CFG.referenceDate);
            if (birth === null || ref === null) return null;
            if (birth.getTime() > ref.getTime()) return null;

            var age = ref.getFullYear() - birth.getFullYear();
            var hadBirthday = (ref.getMonth() > birth.getMonth()) ||
                              (ref.getMonth() === birth.getMonth() && ref.getDate() >= birth.getDate());
            return hadBirthday ? age : age - 1;
        },
    });
JS;

        return $this->buildTargetScript($formId, $targetField, $readonlyTarget, [
            'birthDateField' => $birthDateField,
            // Empty reference date = the browser current date
            'referenceDate' => $fixedReferenceDate,
        ], $customJsBody);
    }
}
