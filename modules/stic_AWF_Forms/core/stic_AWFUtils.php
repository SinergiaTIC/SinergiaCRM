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

class stic_AWFUtils {
    /**
     * Converts a form string value to the correct PHP type based on the CRM field type.
     * @param mixed $valueToCast The value to convert
     * @param ?string $crmFieldType The CRM field type
     * @param ExecutionContext $context The execution context
     * @return mixed The converted value
     */
    public static function castCrmValue(mixed $valueToCast, ?string $crmFieldType, ExecutionContext $context): mixed {
        
        if (is_array($valueToCast)) {
            // If it's an array from a multiselect: Array -> encoded multienum string
            if ($crmFieldType === 'multienum') {
                return encodeMultienumValue($valueToCast);
            }
            // If it's an array with subarrays/objects, store as JSON
            $firstElement = reset($valueToCast);
            if (is_array($firstElement) || is_object($firstElement)) {
                return json_encode($valueToCast, JSON_UNESCAPED_UNICODE);
            }
            // For other array types (not multienum), convert to comma-separated string
            return implode(',', $valueToCast);
        }

        // If no type is defined, treat as text
        if ($crmFieldType === null) {
            $crmFieldType = 'text';
        }

        switch ($crmFieldType) {
            // Boolean
            case 'bool':
            case 'checkbox':
                $lowerValue = strtolower(trim((string)$valueToCast));
                return !($lowerValue === 'false' || $lowerValue === '0' || $lowerValue === 'off' || $lowerValue === '');

            // Numerics
            case 'int':
                return (int)$valueToCast;
            
            case 'float':
            case 'double':
            case 'decimal':
            case 'currency': 
                return (float)$valueToCast;

            // Dates and times
            case 'date':
            case 'time':
            case 'datetime':
            case 'datetimecombo':
                $baseTimestamp = (int)$context->submissionTimestamp;
                // strtotime also handles "today", "+1 day", etc.
                $parsedTime = @strtotime($valueToCast, $baseTimestamp);
                
                if ($parsedTime === false) {
                    $GLOBALS['log']->warn("Line ".__LINE__.": ".__METHOD__.": Can not parse date '{$valueToCast}'.");
                    return null;
                }
                try {
                    $dateTimeObj = new \DateTime();
                    $dateTimeObj->setTimestamp($parsedTime);
                    return $dateTimeObj;
                } catch (\Exception $e) { return null; }

            // Strings
            case 'varchar':
            case 'text':
            case 'relate':
            case 'enum':
            case 'multienum':
            case 'tel':
            case 'url':
            case 'email':
            case 'text':
            default:
                return (string)$valueToCast;
        }
    }

    /** 
     * Generate a summary in HTML with all the data of the form based on the Layout. 
     * 
     * @param ExecutionContext $context The context that contains the data. 
     * @param array $options Display options ['title' => string, 'includeCss' => bool] 
     * @return string An HTML string with the summary table. 
     */
    public static function generateSummaryHtml(ExecutionContext $context, array $options = []): string
    {
        $theme = $context->formConfig->layout->theme;
        $layout = $context->formConfig->layout;
        $state = ['renderedFields' => [], 'renderedGroups' => []];

        // Default options
        $title = $options['title'] ?? '';
        $includeCss = $options['includeCss'] ?? true;

        $fontFamily = 'system-ui, -apple-system, sans-serif';
        $fontSize = 16;
        $textColor = '#212529';
        $borderColor = '#dee2e6';

        if ($includeCss) {
            $fontFamily = $theme->font_family ?? $fontFamily;
            $fontSize = $theme->font_size ?? $fontSize;
            $textColor = $theme->text_color ?? $textColor;
            $borderColor = $theme->border_color ?? $borderColor;
        }
        $formWidth = $theme->form_width ?? '800px';

        $html = "<div style=\"font-family: {$fontFamily};font-size: {$fontSize}px;color: {$textColor};width: {$formWidth};margin: 0 auto;line-height: 1.5;\">";
        if ($title != '') {
            $html .= "<h1>" . htmlspecialchars($title) . "</h1>";
        }
        $html .= "<div>";

        foreach ($layout->structure as $section) {
            $html .= "<div style=\"margin-bottom: 25px; border: 1px solid {$borderColor}; border-radius: 6px; overflow: hidden; background-color: #fff;\">";
            if ($section->showTitle && !empty($section->title)) {
                $html .= "<div style=\"color: {$theme->text_color};background-color: {$theme->page_bg_color};padding: 8px 12px;margin: 0;font-size: 1.2em;font-weight: bold;border-bottom: 2px solid {$borderColor};\">" . htmlspecialchars($section->title) . "</div>";
            }
            $html .= "<table style=\"width: 100%;border-collapse: collapse;margin-bottom: 0px;\">";
            $hasFields = false;

            $entries = $section instanceof FormLayoutGroupSection
                ? self::collectSummaryGroupEntries($section, $context, $state, [], 0)
                : self::collectSummaryElementEntries($section->elements, $context, $state, [], 1);

            foreach ($entries as $entry) {
                if ($entry['type'] === 'heading') {
                    $padding = 12 + ($entry['depth'] * 12);
                    $background = $entry['kind'] === 'group'
                        ? 'rgba(0,0,0,0.05)'
                        : 'rgba(0,0,0,0.03)';
                    $html .= "<tr><td colspan=\"2\" style=\"padding: 8px 12px 8px {$padding}px;font-weight: bold;color: {$textColor};background-color: {$background};border-bottom: 1px solid {$borderColor};\">" . htmlspecialchars($entry['label']) . "</td></tr>";
                    $hasFields = true;
                    continue;
                }
                $html .= self::renderSummaryFieldRow(
                    $entry['field'],
                    $entry['value'],
                    $borderColor,
                    $textColor,
                    $hasFields
                );
            }

            $html .= "</table></div>";
        }

        return $html . "</div></div>";
    }

    /**
     * Renders a single summary table row for a field with the given value.
     * @param FormDataBlockField $fieldDef Field definition
     * @param mixed $value Raw form value
     * @param string $borderColor Table border color
     * @param string $textColor Table text color
     * @param bool $hasFields Set to true when a row is rendered
     * @return string The generated <tr> HTML
     */
    private static function renderSummaryFieldRow(FormDataBlockField $fieldDef, mixed $value, string $borderColor, string $textColor, bool &$hasFields): string {
        $isHtmlValue = false; // Flag to indicate if the value contains HTML (for proper escaping)
        $html = '';

        // Render rating fields with icons
        if ($fieldDef->type_in_form === 'rating') { 
            $rawNum = (int)$value;
            $subtype = !empty($fieldDef->subtype_in_form) ? $fieldDef->subtype_in_form : 'rating_stars';
            $isHtmlValue = true; 
            
            if ($value === '' || $value === null) {
                $displayValue = '<em style="color:#9aa0a6;">[ '.translate('LBL_EMPTY', 'stic_AWF_Responses').' ]</em>';
            } else {
                $displayValue = '<div style="display:inline-flex; gap:10px; align-items:center; font-size:1.5em; line-height:1;">';
                
                // Stars, emojis, thumbs or lights
                if (in_array($subtype, ['rating_stars', 'rating_emoji', 'rating_thumbs', 'rating_lights'])) {
                    $options = [];
                    $isCumulative = false;
                    $isLight = false;
                    $baseColors = []; 
                    
                    // Use bundled SVG icons so summaries do not depend on external hosts.
                    if ($subtype === 'rating_stars') {
                        $isCumulative = true;
                        for ($i = 1; $i <= 5; $i++) {
                            $options[$i] = ['empty' => 'star_empty', 'fill' => 'star_fill'];
                            $baseColors[$i] = 'ffc107'; // Yellow for all stars
                        }
                    } elseif ($subtype === 'rating_emoji') {
                        $options = [
                            1 => ['empty' => 'emoji_angry_empty',   'fill' => 'emoji_angry_fill'],
                            2 => ['empty' => 'emoji_frown_empty',   'fill' => 'emoji_frown_fill'],
                            3 => ['empty' => 'emoji_neutral_empty', 'fill' => 'emoji_neutral_fill'],
                            4 => ['empty' => 'emoji_smile_empty',   'fill' => 'emoji_smile_fill'],
                            5 => ['empty' => 'emoji_laugh_empty',   'fill' => 'emoji_laugh_fill']
                        ];
                        $baseColors = [1 => 'dc3545', 2 => 'fd7e14', 3 => 'ffc107', 4 => '20c997', 5 => '198754'];
                    } elseif ($subtype === 'rating_thumbs') {
                        $options = [
                            1 => ['empty' => 'thumb_down_empty', 'fill' => 'thumb_down_fill'],
                            5 => ['empty' => 'thumb_up_empty',   'fill' => 'thumb_up_fill']
                        ];
                        $baseColors = [1 => 'dc3545', 5 => '198754'];
                    } elseif ($subtype === 'rating_lights') {
                        $isLight = true;
                        $options = [
                            1 => ['empty' => 'circle_fill', 'fill' => 'circle_fill'],
                            3 => ['empty' => 'circle_fill', 'fill' => 'circle_fill'],
                            5 => ['empty' => 'circle_fill', 'fill' => 'circle_fill']
                        ];
                        $baseColors = [1 => 'dc3545', 3 => 'ffc107', 5 => '198754'];
                    }
                    $displayValue = '<div style="display:inline-flex; gap:12px; align-items:center;">';

                    // Render each icon
                    foreach ($options as $val => $iconNames) {
                        $active = $isCumulative ? ($val <= $rawNum) : ($val === $rawNum);
                        
                        $iconName = $active ? $iconNames['fill'] : $iconNames['empty'];
                        $targetColor = $baseColors[$val];

                        if ($active) {
                            $colorHex = $targetColor;
                            $scale = 'transform: scale(1.6);';
                        } else {
                            $colorHex = $isLight ? $targetColor : 'adb5bd';
                            $alfa = $isLight ? '20' : '80'; 
                            $colorHex .= $alfa;
                            $scale = '';
                        }
                        
                        $svg = self::getRawSvgIcon($iconName);
                        $svg = str_replace(
                            ['width="16"', 'height="16"'],
                            ['width="1.5em"', 'height="1.5em"'],
                            $svg
                        );
                        $svg = str_replace('<svg ', "<svg style='color:#{$colorHex};{$scale}' ", $svg);
                        $displayValue .= "<span role='img' aria-label='rating' style='display:inline-block; vertical-align:middle; margin-right:6px;'>{$svg}</span>";
                    }
                    $displayValue .= '</div>';
                }

                // NPS (0 to 10)
                elseif ($subtype === 'rating_nps') {
                    $primaryColor = $fieldDef->data_block->form_config?->layout?->theme?->primary_color ?? '#0d6efd';
                    $primaryTextColor = self::getContrastColor($primaryColor);
                    $displayValue = '<div style="display:flex; width:100%; gap:2px;">';
                    for ($i = 0; $i <= 10; $i++) {
                        $active = ($i === $rawNum);
                        if ($active) {
                            $bg = $primaryColor; $color = $primaryTextColor; $border = $primaryColor;
                        } else {
                            $bg = 'transparent'; $color = '#6c757d'; $border = '#dee2e6';
                        }
                        $opacity = $active ? '1' : '0.6';
                        $displayValue .= "<span style='flex:1; text-align:center; padding:5px 2px; font-weight:bold; background-color:{$bg}; color:{$color}; border:1px solid {$border}; border-radius:3px; opacity:{$opacity};'>{$i}</span>";
                    }
                    $displayValue .= '</div>';
                }
                $displayValue .= '</div>';
            }
        }
        // Boolean (checkboxes and Switches)
        elseif ($fieldDef->type === 'bool' || $fieldDef->type === 'checkbox' || in_array($fieldDef->subtype_in_form, ['select_checkbox', 'select_switch'])) {
            global $app_strings;
            $isTrue = ($value === '1' || $value === 'on' || $value === 'true' || $value === true);
            $yesStr = $app_strings['LBL_YES'] ?? 'Yes';
            $noStr  = $app_strings['LBL_NO'] ?? 'No';
            
            if ($isTrue) {
                $displayValue = "<span style='color: #198754; font-weight: bold;'>✓ {$yesStr}</span>";
            } else {
                $displayValue = "<span style='color: #dc3545;'>✗ {$noStr}</span>";
            }
            $isHtmlValue = true; // Do not scape the string
        }
        // Dates and times
        elseif (in_array($fieldDef->type, ['date', 'datetime', 'datetimecombo']) || in_array($fieldDef->subtype_in_form, ['date', 'date_time', 'date_datetime'])) {
            if ($value === '' || $value === null) {
                $displayValue = '<em style="color:#9aa0a6;">[ '.translate('LBL_EMPTY', 'stic_AWF_Responses').' ]</em>';
                $isHtmlValue = true;
            } else {
                global $timedate;
                try {
                    $dt = new \DateTime($value);
                    if ($fieldDef->type === 'date' || $fieldDef->subtype_in_form === 'date') {
                        $displayValue = $timedate->asUserDate($dt);
                    } elseif ($fieldDef->subtype_in_form === 'date_time') {
                        $displayValue = $timedate->asUserTime($dt);
                    } else {
                        $displayValue = $timedate->asUser($dt);
                    }
                } catch (\Exception $e) {
                    $displayValue = $value; 
                }
            }
        }
        // Enum and multienum with value options: we display the text instead of the value
        elseif (!empty($fieldDef->value_options)) {
            // Helper function to find the text of a value
            $findLabel = function($val) use ($fieldDef) {
                foreach ($fieldDef->value_options as $opt) {
                    if ($opt->value == $val) return $opt->text;
                }
                return $val; 
            };

            if (is_array($value)) {
                $labels = array_map($findLabel, $value);
                $displayValue = implode(', ', $labels);
            } else {
                $displayValue = $findLabel($value);
            }
        } 
        // For other fields, we display the value directly (after converting arrays to strings)
        else {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $displayValue = $value;
        }
        
        // If the value does not contain HTML (like the rating field), we escape it to prevent XSS and preserve formatting
        if (!$isHtmlValue) {
            $displayValue = nl2br(htmlspecialchars((string)$displayValue));
        }

        $html .= "<tr>";
        $html .= "<td style=\"padding: 8px 12px;border-bottom: 1px solid {$borderColor};vertical-align: top;width: 35%;font-weight: bold;color: {$textColor};background-color: rgba(0,0,0,0.02);\">" . htmlspecialchars($fieldDef->label) . "</td>";
        $html .= "<td style=\"padding: 8px 12px;border-bottom: 1px solid {$borderColor};vertical-align: top;width: 65%;\">" . $displayValue . "</td>";
        $html .= "</tr>";
        $hasFields = true;

        return $html;
    }

    /**
     * Generates a plain-text summary with all form data based on the Layout.
     *
     * @param ExecutionContext $context The context containing the data.
     * @param array $options Display options ['title' => string] 
     * @return string A plain-text string with the summary.
     */
    public static function generateSummaryText(ExecutionContext $context, array $options = []): string
    {
        $layout = $context->formConfig->layout;
        $state = ['renderedFields' => [], 'renderedGroups' => []];
        $lines = [];

        $title = $options['title'] ?? '';
        if ($title != '') {
            $lines[] = mb_strtoupper($title);
            $lines[] = str_repeat('=', mb_strlen($title));
            $lines[] = '';
        }

        foreach ($layout->structure as $section) {
            if ($section->showTitle && !empty($section->title)) {
                $sectionTitle = mb_strtoupper($section->title);
                $lines[] = $sectionTitle;
                $lines[] = str_repeat('-', mb_strlen($sectionTitle));
            } else {
                $lines[] = '--------------------';
            }

            $entries = $section instanceof FormLayoutGroupSection
                ? self::collectSummaryGroupEntries($section, $context, $state, [], 0)
                : self::collectSummaryElementEntries($section->elements, $context, $state, [], 1);

            foreach ($entries as $entry) {
                $indent = str_repeat('  ', $entry['depth']);
                if ($entry['type'] === 'heading') {
                    $label = $entry['kind'] === 'group' ? $entry['label'] : mb_strtoupper($entry['label']);
                    $lines[] = $indent . $label;
                    continue;
                }
                $lines[] = $indent . self::formatSummaryTextValue($entry['field'], $entry['value']);
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /** Returns the internal instance-template section of a group, if present. */
    private static function summaryGroupTemplate(FormLayoutSection $section): ?FormLayoutSection
    {
        foreach ($section->elements as $element) {
            if ($element instanceof FormLayoutSection && $element->groupTemplate) {
                return $element;
            }
        }
        return null;
    }

    /** Resolves the root block represented by a designated group section. */
    private static function summaryGroupRoot(FormLayoutSection $section, FormConfig $config): ?FormDataBlock
    {
        if (!($section instanceof FormLayoutGroupSection)) {
            return null;
        }
        return $config->data_blocks[$section->groupRootBlockId] ?? null;
    }

    /** Returns the block-local instance vector, or null when it is out of scope. */
    private static function summaryBlockIndexes(FormDataBlock $block, array $contextIndexes): ?array
    {
        $depth = $block->getLoopDepth();
        if ($depth === 0) {
            return [];
        }
        if (count($contextIndexes) < $depth) {
            return null;
        }
        return array_slice($contextIndexes, 0, $depth);
    }

    /** Returns the fields selected by one layout element, in layout order. */
    private static function summaryElementFieldNames(FormLayoutElement $element, FormConfig $config): array
    {
        $block = $config->data_blocks[$element->ref_id] ?? null;
        if (!$block) {
            return [];
        }

        if ($element->type === 'field') {
            $field = $block->fields[$element->field_name] ?? null;
            return $field && $field->type_field !== DataBlockFieldType::FIXED
                ? [$element->field_name]
                : [];
        }

        if ($element->type !== 'datablock') {
            return [];
        }

        $fieldNames = [];
        foreach ($block->fields as $fieldName => $fieldDef) {
            if ($fieldDef->type_field !== DataBlockFieldType::FIXED) {
                $fieldNames[] = $fieldName;
            }
        }
        return $fieldNames;
    }

    /** Resolves one field value from scalar or instance-aware form data. */
    private static function summaryElementValue(
        FormDataBlock $block,
        FormDataBlockField $fieldDef,
        array $blockIndexes,
        ExecutionContext $context
    ): mixed {
        if ($blockIndexes === []) {
            $formKey = $fieldDef->getPhpKey();
            $value = $context->formData[$formKey] ?? '';
            if ($fieldDef->type_in_form === 'file') {
                $value = $context->uploadedFiles[$formKey]['name'] ?? $value;
            }
            return $value;
        }

        $resolved = new DataBlockResolved($block, $context->formData, $context, $blockIndexes);
        return $resolved->getFieldValue($fieldDef->name)?->value
            ?? $resolved->getDetachedFieldValue($fieldDef->name)?->value
            ?? '';
    }

    /** Collects ordered summary entries for ordinary and nested sections. */
    private static function collectSummaryElementEntries(
        array $elements,
        ExecutionContext $context,
        array &$state,
        array $contextIndexes,
        int $depth
    ): array {
        $entries = [];
        foreach ($elements as $element) {
            if ($element instanceof FormLayoutSection) {
                if ($element instanceof FormLayoutGroupSection) {
                    $entries = array_merge(
                        $entries,
                        self::collectSummaryGroupEntries($element, $context, $state, $contextIndexes, $depth)
                    );
                    continue;
                }
                if (!$element->groupTemplate && $element->showTitle && !empty($element->title)) {
                    $entries[] = ['type' => 'heading', 'kind' => 'section', 'label' => $element->title, 'depth' => $depth];
                }
                $implicitGroupRoot = self::summaryImplicitGroupRoot($element, $context->formConfig, $contextIndexes);
                if ($implicitGroupRoot) {
                    $entries = array_merge(
                        $entries,
                        self::collectSummaryBlockGroupEntries($implicitGroupRoot, $element->elements, $context, $state, $contextIndexes, $depth)
                    );
                    continue;
                }
                $entries = array_merge(
                    $entries,
                    self::collectSummaryElementEntries($element->elements, $context, $state, $contextIndexes, $depth + 1)
                );
                continue;
            }

            if (!($element instanceof FormLayoutElement)) {
                continue;
            }
            $block = $context->formConfig->data_blocks[$element->ref_id] ?? null;
            if (!$block) {
                continue;
            }
            $blockIndexes = self::summaryBlockIndexes($block, $contextIndexes);
            if ($blockIndexes === null) {
                continue;
            }

            foreach (self::summaryElementFieldNames($element, $context->formConfig) as $fieldName) {
                $fieldDef = $block->fields[$fieldName] ?? null;
                if (!$fieldDef || empty($fieldDef->label)) {
                    continue;
                }
                $instanceKey = implode(':', $blockIndexes);
                $fieldKey = $block->id . '::' . $fieldName . '::' . $instanceKey;
                if (isset($state['renderedFields'][$fieldKey])) {
                    continue;
                }
                $state['renderedFields'][$fieldKey] = true;
                $entries[] = [
                    'type' => 'field',
                    'field' => $fieldDef,
                    'value' => self::summaryElementValue($block, $fieldDef, $blockIndexes, $context),
                    'depth' => $depth,
                ];
            }
        }
        return $entries;
    }

    /** Detects legacy hosts that contain a loop head without a designated group section. */
    private static function summaryImplicitGroupRoot(
        FormLayoutSection $section,
        FormConfig $config,
        array $contextIndexes
    ): ?FormDataBlock {
        foreach ($section->elements as $element) {
            if (!($element instanceof FormLayoutElement)) {
                continue;
            }
            $block = $config->data_blocks[$element->ref_id] ?? null;
            if (!$block || (!$block->isRepeatable() && !$block->isOptional())) {
                continue;
            }
            if ($block->getLoopDepth() > count($contextIndexes)) {
                return $block;
            }
        }
        return null;
    }

    /** Collects one block's group instances, designated or legacy. */
    private static function collectSummaryBlockGroupEntries(
        FormDataBlock $rootBlock,
        array $contentElements,
        ExecutionContext $context,
        array &$state,
        array $parentIndexes,
        int $depth
    ): array {
        $groupKey = $rootBlock->id . '::' . implode(':', $parentIndexes);
        if (isset($state['renderedGroups'][$groupKey])) {
            return [];
        }
        $state['renderedGroups'][$groupKey] = true;
        $entries = [];

        // Simple groups have no loop: render their content once in the parent scope.
        if (!$rootBlock->isRepeatable() && !$rootBlock->isOptional()) {
            return self::collectSummaryElementEntries($contentElements, $context, $state, $parentIndexes, $depth + 1);
        }

        $instances = DataBlockResolved::resolveInstances($rootBlock, $context->formData, $context, $parentIndexes);
        foreach ($instances as $instance) {
            $instanceIndexes = $instance->getLoopIndexes();
            $instanceNumber = (int)end($instanceIndexes) + 1;
            $entries[] = [
                'type' => 'heading',
                'kind' => 'group',
                'label' => rtrim($rootBlock->text, ' :') . ' #' . $instanceNumber,
                'depth' => $depth,
            ];
            $entries = array_merge(
                $entries,
                self::collectSummaryElementEntries($contentElements, $context, $state, $instanceIndexes, $depth + 1)
            );
        }
        return $entries;
    }

    /** Collects group instances while preserving nested section order. */
    private static function collectSummaryGroupEntries(
        FormLayoutSection $section,
        ExecutionContext $context,
        array &$state,
        array $parentIndexes,
        int $depth
    ): array {
        $rootBlock = self::summaryGroupRoot($section, $context->formConfig);
        if (!$rootBlock) {
            return [];
        }

        $template = self::summaryGroupTemplate($section);
        $contentElements = $template ? $template->elements : $section->elements;
        $entries = [];

        if ($depth > 0 && $section->showTitle && !empty($section->title)) {
            $entries[] = ['type' => 'heading', 'kind' => 'section', 'label' => $section->title, 'depth' => $depth];
        }

        return array_merge(
            $entries,
            self::collectSummaryBlockGroupEntries($rootBlock, $contentElements, $context, $state, $parentIndexes, $depth)
        );
    }

    /**
     * Formats one "Label: Value" line for the plain-text summary, resolving
     * value-option labels and flattening arrays.
     */
    private static function formatSummaryTextValue(FormDataBlockField $fieldDef, $value): string {
        if (!empty($fieldDef->value_options)) {
            $findLabel = function ($val) use ($fieldDef) {
                foreach ($fieldDef->value_options as $opt) {
                    if ($opt->value == $val) return $opt->text;
                }
                return $val;
            };
            if (is_array($value)) {
                $labels = array_map($findLabel, $value);
                $displayValue = implode(', ', $labels);
            } else {
                $displayValue = $findLabel($value);
            }
        } else {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $displayValue = $value;
        }
        return rtrim($fieldDef->label, ' :') . ': ' . $displayValue;
    }

    /**
     * Replaces legacy Iconify rating images with bundled inline SVG. This keeps
     * already stored response summaries working without rewriting their HTML.
     */
    public static function inlineLegacyRatingIcons(string $html): string
    {
        $iconMap = [
            'bi:star' => 'star_empty',
            'bi:star-fill' => 'star_fill',
            'bi:emoji-angry' => 'emoji_angry_empty',
            'bi:emoji-angry-fill' => 'emoji_angry_fill',
            'bi:emoji-frown' => 'emoji_frown_empty',
            'bi:emoji-frown-fill' => 'emoji_frown_fill',
            'bi:emoji-neutral' => 'emoji_neutral_empty',
            'bi:emoji-neutral-fill' => 'emoji_neutral_fill',
            'bi:emoji-smile' => 'emoji_smile_empty',
            'bi:emoji-smile-fill' => 'emoji_smile_fill',
            'bi:emoji-laughing' => 'emoji_laugh_empty',
            'bi:emoji-laughing-fill' => 'emoji_laugh_fill',
            'bi:hand-thumbs-down' => 'thumb_down_empty',
            'bi:hand-thumbs-down-fill' => 'thumb_down_fill',
            'bi:hand-thumbs-up' => 'thumb_up_empty',
            'bi:hand-thumbs-up-fill' => 'thumb_up_fill',
            'bi:circle-fill' => 'circle_fill',
        ];

        return preg_replace_callback(
            '~<img\s+src=([\'"])https://api\.iconify\.design/([^\'"]+)\.svg\?color=%23([0-9a-fA-F]{6,8})\1\s+style=([\'"])(.*?)\4\s+alt=[\'"]rating[\'"]\s*/?>~i',
            function (array $matches) use ($iconMap): string {
                $iconName = $iconMap[$matches[2]] ?? '';
                if ($iconName === '') {
                    return $matches[0];
                }
                $svg = self::getRawSvgIcon($iconName);
                if ($svg === '') {
                    return $matches[0];
                }
                $svg = str_replace(
                    ['width="16"', 'height="16"'],
                    ['width="1.5em"', 'height="1.5em"'],
                    $svg
                );
                $scale = preg_match('/transform:\s*scale\(1\.6\)/', $matches[5])
                    ? 'transform: scale(1.6);'
                    : '';
                $svg = str_replace('<svg ', "<svg style='color:#{$matches[3]};{$scale}' ", $svg);
                return "<span role='img' aria-label='rating' style='display:inline-block; vertical-align:middle; margin-right:6px;'>{$svg}</span>";
            },
            $html
        ) ?? $html;
    }

    /**
     * Returns the raw SVG string for a given icon name. This is used for rendering icons in the rating field (e.g., stars). 
     * The method contains predefined SVGs for supported icons such as 'star_fill', 'star_empty', 'emoji_angry', and 'emoji_frown'.
     * 
     * @param string $name The name of the icon to retrieve (e.g., 'star_fill' or 'star')
     * @return string The raw SVG string corresponding to the requested icon, or an empty string
     */
    public static function getRawSvgIcon(string $name): string {
        $icons = [
            'star_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-star" viewBox="0 0 16 16"><path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/></svg>',
            'star_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-star-fill" viewBox="0 0 16 16"><path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/></svg>',
            'emoji_angry_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-angry" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4.285 12.433a.5.5 0 0 0 .683-.183A3.5 3.5 0 0 1 8 10.5c1.295 0 2.426.703 3.032 1.75a.5.5 0 0 0 .866-.5A4.5 4.5 0 0 0 8 9.5a4.5 4.5 0 0 0-3.898 2.25.5.5 0 0 0 .183.683m6.991-8.38a.5.5 0 1 1 .448.894l-1.009.504c.176.27.285.64.285 1.049 0 .828-.448 1.5-1 1.5s-1-.672-1-1.5c0-.247.04-.48.11-.686a.502.502 0 0 1 .166-.761zm-6.552 0a.5.5 0 0 0-.448.894l1.009.504A1.94 1.94 0 0 0 5 6.5C5 7.328 5.448 8 6 8s1-.672 1-1.5c0-.247-.04-.48-.11-.686a.502.502 0 0 0-.166-.761z"/></svg>',
            'emoji_angry_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-angry-fill" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16M4.053 4.276a.5.5 0 0 1 .67-.223l2 1a.5.5 0 0 1 .166.76c.071.206.111.44.111.687C7 7.328 6.552 8 6 8s-1-.672-1-1.5c0-.408.109-.778.285-1.049l-1.009-.504a.5.5 0 0 1-.223-.67zm.232 8.157a.5.5 0 0 1-.183-.683A4.5 4.5 0 0 1 8 9.5a4.5 4.5 0 0 1 3.898 2.25.5.5 0 1 1-.866.5A3.5 3.5 0 0 0 8 10.5a3.5 3.5 0 0 0-3.032 1.75.5.5 0 0 1-.683.183M10 8c-.552 0-1-.672-1-1.5 0-.247.04-.48.11-.686a.502.502 0 0 1 .166-.761l2-1a.5.5 0 1 1 .448.894l-1.009.504c.176.27.285.64.285 1.049 0 .828-.448 1.5-1 1.5"/></svg>',
            'emoji_frown_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-frown" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4.285 12.433a.5.5 0 0 0 .683-.183A3.5 3.5 0 0 1 8 10.5c1.295 0 2.426.703 3.032 1.75a.5.5 0 0 0 .866-.5A4.5 4.5 0 0 0 8 9.5a4.5 4.5 0 0 0-3.898 2.25.5.5 0 0 0 .183.683M7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5m4 0c0 .828-.448 1.5-1 1.5s-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5"/></svg>',
            'emoji_frown_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-frown-fill" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16M7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5m-2.715 5.933a.5.5 0 0 1-.183-.683A4.5 4.5 0 0 1 8 9.5a4.5 4.5 0 0 1 3.898 2.25.5.5 0 0 1-.866.5A3.5 3.5 0 0 0 8 10.5a3.5 3.5 0 0 0-3.032 1.75.5.5 0 0 1-.683.183M10 8c-.552 0-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5S10.552 8 10 8"/></svg>',
            'emoji_neutral_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-neutral" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4 10.5a.5.5 0 0 0 .5.5h7a.5.5 0 0 0 0-1h-7a.5.5 0 0 0-.5.5m3-4C7 5.672 6.552 5 6 5s-1 .672-1 1.5S5.448 8 6 8s1-.672 1-1.5m4 0c0-.828-.448-1.5-1-1.5s-1 .672-1 1.5S9.448 8 10 8s1-.672 1-1.5"/></svg>',
            'emoji_neutral_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-neutral-fill" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16M7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5m-3 4a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5M10 8c-.552 0-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5S10.552 8 10 8"/></svg>',
            'emoji_smile_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-smile" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4.285 9.567a.5.5 0 0 1 .683.183A3.5 3.5 0 0 0 8 11.5a3.5 3.5 0 0 0 3.032-1.75.5.5 0 1 1 .866.5A4.5 4.5 0 0 1 8 12.5a4.5 4.5 0 0 1-3.898-2.25.5.5 0 0 1 .183-.683M7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5m4 0c0 .828-.448 1.5-1 1.5s-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5"/></svg>',
            'emoji_smile_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-smile-fill" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16M7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5M4.285 9.567a.5.5 0 0 1 .683.183A3.5 3.5 0 0 0 8 11.5a3.5 3.5 0 0 0 3.032-1.75.5.5 0 1 1 .866.5A4.5 4.5 0 0 1 8 12.5a4.5 4.5 0 0 1-3.898-2.25.5.5 0 0 1 .183-.683M10 8c-.552 0-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5S10.552 8 10 8"/></svg>',
            'emoji_laugh_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-laughing" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M12.331 9.5a1 1 0 0 1 0 1A5 5 0 0 1 8 13a5 5 0 0 1-4.33-2.5A1 1 0 0 1 4.535 9h6.93a1 1 0 0 1 .866.5M7 6.5c0 .828-.448 0-1 0s-1 .828-1 0S5.448 5 6 5s1 .672 1 1.5m4 0c0 .828-.448 0-1 0s-1 .828-1 0S9.448 5 10 5s1 .672 1 1.5"/></svg>',
            'emoji_laugh_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-emoji-laughing-fill" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16M7 6.5c0 .501-.164.396-.415.235C6.42 6.629 6.218 6.5 6 6.5s-.42.13-.585.235C5.164 6.896 5 7 5 6.5 5 5.672 5.448 5 6 5s1 .672 1 1.5m5.331 3a1 1 0 0 1 0 1A5 5 0 0 1 8 13a5 5 0 0 1-4.33-2.5A1 1 0 0 1 4.535 9h6.93a1 1 0 0 1 .866.5m-1.746-2.765C10.42 6.629 10.218 6.5 10 6.5s-.42.13-.585.235C9.164 6.896 9 7 9 6.5c0-.828.448-1.5 1-1.5s1 .672 1 1.5c0 .501-.164.396-.415.235"/></svg>',
            'thumb_down_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-hand-thumbs-down" viewBox="0 0 16 16"><path d="M8.864 15.674c-.956.24-1.843-.484-1.908-1.42-.072-1.05-.23-2.015-.428-2.59-.125-.36-.479-1.012-1.04-1.638-.557-.624-1.282-1.179-2.131-1.41C2.685 8.432 2 7.85 2 7V3c0-.845.682-1.464 1.448-1.546 1.07-.113 1.564-.415 2.068-.723l.048-.029c.272-.166.578-.349.97-.484C6.931.08 7.395 0 8 0h3.5c.937 0 1.599.478 1.934 1.064.164.287.254.607.254.913 0 .152-.023.312-.077.464.201.262.38.577.488.9.11.33.172.762.004 1.15.069.13.12.268.159.403.077.27.113.567.113.856s-.036.586-.113.856c-.035.12-.08.244-.138.363.394.571.418 1.2.234 1.733-.206.592-.682 1.1-1.2 1.272-.847.283-1.803.276-2.516.211a10 10 0 0 1-.443-.05 9.36 9.36 0 0 1-.062 4.51c-.138.508-.55.848-1.012.964zM11.5 1H8c-.51 0-.863.068-1.14.163-.281.097-.506.229-.776.393l-.04.025c-.555.338-1.198.73-2.49.868-.333.035-.554.29-.554.55V7c0 .255.226.543.62.65 1.095.3 1.977.997 2.614 1.709.635.71 1.064 1.475 1.238 1.977.243.7.407 1.768.482 2.85.025.362.36.595.667.518l.262-.065c.16-.04.258-.144.288-.255a8.34 8.34 0 0 0-.145-4.726.5.5 0 0 1 .595-.643h.003l.014.004.058.013a9 9 0 0 0 1.036.157c.663.06 1.457.054 2.11-.163.175-.059.45-.301.57-.651.107-.308.087-.67-.266-1.021L12.793 7l.353-.354c.043-.042.105-.14.154-.315.048-.167.075-.37.075-.581s-.027-.414-.075-.581c-.05-.174-.111-.273-.154-.315l-.353-.354.353-.354c.047-.047.109-.176.005-.488a2.2 2.2 0 0 0-.505-.804l-.353-.354.353-.354c.006-.005.041-.05.041-.17a.9.9 0 0 0-.121-.415C12.4 1.272 12.063 1 11.5 1"/></svg>',
            'thumb_down_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-hand-thumbs-down-fill" viewBox="0 0 16 16"><path d="M6.956 14.534c.065.936.952 1.659 1.908 1.42l.261-.065a1.38 1.38 0 0 0 1.012-.965c.22-.816.533-2.512.062-4.51q.205.03.443.051c.713.065 1.669.071 2.516-.211.518-.173.994-.68 1.2-1.272a1.9 1.9 0 0 0-.234-1.734c.058-.118.103-.242.138-.362.077-.27.113-.568.113-.856 0-.29-.036-.586-.113-.857a2 2 0 0 0-.16-.403c.169-.387.107-.82-.003-1.149a3.2 3.2 0 0 0-.488-.9c.054-.153.076-.313.076-.465a1.86 1.86 0 0 0-.253-.912C13.1.757 12.437.28 11.5.28H8c-.605 0-1.07.08-1.466.217a4.8 4.8 0 0 0-.97.485l-.048.029c-.504.308-.999.61-2.068.723C2.682 1.815 2 2.434 2 3.279v4c0 .851.685 1.433 1.357 1.616.849.232 1.574.787 2.132 1.41.56.626.914 1.28 1.039 1.638.199.575.356 1.54.428 2.591"/></svg>',
            'thumb_up_empty' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-hand-thumbs-up" viewBox="0 0 16 16"><path d="M8.864.046C7.908-.193 7.02.53 6.956 1.466c-.072 1.051-.23 2.016-.428 2.59-.125.36-.479 1.013-1.04 1.639-.557.623-1.282 1.178-2.131 1.41C2.685 7.288 2 7.87 2 8.72v4.001c0 .845.682 1.464 1.448 1.545 1.07.114 1.564.415 2.068.723l.048.03c.272.165.578.348.97.484.397.136.861.217 1.466.217h3.5c.937 0 1.599-.477 1.934-1.064a1.86 1.86 0 0 0 .254-.912c0-.152-.023-.312-.077-.464.201-.263.38-.578.488-.901.11-.33.172-.762.004-1.149.069-.13.12-.269.159-.403.077-.27.113-.568.113-.857 0-.288-.036-.585-.113-.856a2 2 0 0 0-.138-.362 1.9 1.9 0 0 0 .234-1.734c-.206-.592-.682-1.1-1.2-1.272-.847-.282-1.803-.276-2.516-.211a10 10 0 0 0-.443.05 9.4 9.4 0 0 0-.062-4.509A1.38 1.38 0 0 0 9.125.111zM11.5 14.721H8c-.51 0-.863-.069-1.14-.164-.281-.097-.506-.228-.776-.393l-.04-.024c-.555-.339-1.198-.731-2.49-.868-.333-.036-.554-.29-.554-.55V8.72c0-.254.226-.543.62-.65 1.095-.3 1.977-.996 2.614-1.708.635-.71 1.064-1.475 1.238-1.978.243-.7.407-1.768.482-2.85.025-.362.36-.594.667-.518l.262.066c.16.04.258.143.288.255a8.34 8.34 0 0 1-.145 4.725.5.5 0 0 0 .595.644l.003-.001.014-.003.058-.014a9 9 0 0 1 1.036-.157c.663-.06 1.457-.054 2.11.164.175.058.45.3.57.65.107.308.087.67-.266 1.022l-.353.353.353.354c.043.043.105.141.154.315.048.167.075.37.075.581 0 .212-.027.414-.075.582-.05.174-.111.272-.154.315l-.353.353.353.354c.047.047.109.177.005.488a2.2 2.2 0 0 1-.505.805l-.353.353.353.354c.006.005.041.05.041.17a.9.9 0 0 1-.121.416c-.165.288-.503.56-1.066.56z"/></svg>',
            'thumb_up_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-hand-thumbs-up-fill" viewBox="0 0 16 16"><path d="M6.956 1.745C7.021.81 7.908.087 8.864.325l.261.066c.463.116.874.456 1.012.965.22.816.533 2.511.062 4.51a10 10 0 0 1 .443-.051c.713-.065 1.669-.072 2.516.21.518.173.994.681 1.2 1.273.184.532.16 1.162-.234 1.733q.086.18.138.363c.077.27.113.567.113.856s-.036.586-.113.856c-.039.135-.09.273-.16.404.169.387.107.819-.003 1.148a3.2 3.2 0 0 1-.488.901c.054.152.076.312.076.465 0 .305-.089.625-.253.912C13.1 15.522 12.437 16 11.5 16H8c-.605 0-1.07-.081-1.466-.218a4.8 4.8 0 0 1-.97-.484l-.048-.03c-.504-.307-.999-.609-2.068-.722C2.682 14.464 2 13.846 2 13V9c0-.85.685-1.432 1.357-1.615.849-.232 1.574-.787 2.132-1.41.56-.627.914-1.28 1.039-1.639.199-.575.356-1.539.428-2.59z"/></svg>',
            'circle_fill' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-circle-fill" viewBox="0 0 16 16"><circle cx="8" cy="8" r="8"/></svg>'
        ];
        return $icons[$name] ?? '';
    }

    /**
     * Render a basic HTML page using the form styles
     * @param ?FormConfig $config The form configuration to extract styles from (can be null for defaults)
     * @param string $title The title of the page (also used in the <title> tag)
     * @param string $titleHtml The HTML content for the title (can include styling, different from the plain text $title)
     * @param string $messageHtml The HTML content for the message/body of the page
     * 
     */
    public static function renderGenericResponseHtml(?FormConfig $config, string $title, string $titleHtml, string $messageHtml): void
    {
        // Clear the output buffer to remove previous warnings or errors
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Avoid showing new errors or warnings
        ini_set('display_errors', 0);
        error_reporting(0);
        
        $theme = $config?->layout?->theme ?? new FormTheme();
        $fontFamily = $theme->font_family ?? 'sans-serif';
        $bgColor = $theme->page_bg_color ?? '#f8f9fa';
        $textColor = $theme->text_color ?? '#212529';
        $formBg = $theme->form_bg_color ?? '#ffffff';
        $primaryColor = $theme->primary_color ?? '#0d6efd';
        // Primary color as text: light colors are unreadable on the light page background, use the darkened variant
        $primaryAsText = (self::getYiq($primaryColor) >= 140) ? self::darkenColor($primaryColor, 60) : $primaryColor;
        $customCss = $config?->layout?->custom_css ?? '';
        $customJs = $config?->layout?->custom_js ?? '';
        
        echo "
<!DOCTYPE html>
<html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>{$title}</title>
        <style>
            body { font-family: {$fontFamily}; background-color: {$bgColor}; color: {$textColor}; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
            .message-card { background-color: {$formBg}; padding: 40px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 600px; width: 90%; text-align: center; }
            h1 { color: {$primaryAsText}; margin-bottom: 20px; }
            .btn-primary { background-color: {$primaryColor}; border-color: {$primaryColor}; color: {$textColor}; }
            {$customCss}
        </style>
    </head>
    <body>
        <div class='message-card'>
            <h1>{$titleHtml}</h1>
            <div>{$messageHtml}</div>
        </div>";
        if (!empty($customJs)) { 
            echo "<script>" . $customJs . "</script>"; 
        }
        echo "
    </body>
</html>";
        
        sugar_cleanup(true);
    }

    /**
     * Render a generic error page with a standard title and message, using form styles if available
     * @param ?FormConfig $config The form configuration to extract styles from (can be null for defaults)
     */
    public static function renderGenericResponseError(?FormConfig $config): void
    {
        $title = translate('LBL_ERROR_GENERIC_TITLE', 'stic_AWF_Responses');
        $msg = translate('LBL_ERROR_GENERIC_MSG', 'stic_AWF_Responses');
        self::renderGenericResponse($config, $title, $msg);
    }

    /**
     * Render a generic success page with a standard title and message, using form styles if available
     * @param ?FormConfig $config The form configuration to extract styles from (can be null for defaults)
     */
    public static function renderGenericResponseSuccess(?FormConfig $config): void
    {
        $title = $config?->layout->processed_form_title ?? translate('LBL_THEME_PROCESSED_FORM_TITLE_VALUE', 'stic_AWF_Forms');
        $msg = $config?->layout->processed_form_text ?? translate('LBL_THEME_PROCESSED_FORM_TEXT_VALUE', 'stic_AWF_Forms');
        self::renderGenericResponse($config, $title, $msg);
    }

    /**
     * Render a basic HTML page using the form styles
     * @param ?FormConfig $config The form configuration to extract styles from (can be null for defaults)
     * @param string $title The title of the page (also used in the <title> tag and as a heading)
     * @param string $message The message/body of the page (plain text, will be escaped and newlines converted to <br>) 
     */
    public static function renderGenericResponse(?FormConfig $config, string $title, string $message): void
    {
        $title = htmlspecialchars($title);
        $message = nl2br(htmlspecialchars($message));

        self::renderGenericResponseHtml($config, $title, $title, $message);
    }

    /**
     * Render an error page with a back button using form styles
     * @param ?FormConfig $formConfig The form configuration to extract styles from (can be null for defaults)
     * @param string $title The title of the error page
     * @param array $errors An array of error messages to display
     */
    public static function renderErrorWithBackButton(?FormConfig $formConfig, string $title, array $errors): void
    {
        $title = htmlspecialchars($title);

        // Generate the HTML list of errors
        $errorListHtml = "<ul>";
        foreach ($errors as $err) {
            $errorListHtml .= "<li>" . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . "</li>";
        }
        $errorListHtml .= "</ul>";

        // Add the Javascript History Back button
        $backButtonHtml = "
        <div style='margin-top: 20px; text-align: center;'>
            <button onclick='window.history.back()' class='btn btn-primary' style='padding: 10px 20px; font-size: 16px; cursor: pointer;'>
                " . translate('LBL_BUTTON_GO_BACK_AND_FIX', 'stic_AWF_Responses') . "
            </button>
        </div>";

        // Combine the error list and back button into the final HTML
        $finalHtml = $errorListHtml . $backButtonHtml;

        self::renderGenericResponseHtml($formConfig, $title, $title, $finalHtml);
    }


    /**
     * Render a basic HTML page to respond to Spam (avoiding extra processing)
     */
    public static function renderGenericSpamResponse()
    {
        $title = htmlspecialchars(translate('LBL_THEME_RECEIPT_FORM_TITLE_VALUE', 'stic_AWF_Forms'));
        $message = nl2br(htmlspecialchars(translate('LBL_THEME_RECEIPT_FORM_TEXT_VALUE', 'stic_AWF_Forms')));

        $fontFamily = 'sans-serif';
        $bgColor = '#f8f9fa';
        $textColor = '#212529';
        $formBg = '#ffffff';
        $primaryColor = '#0d6efd';
        
        echo "
<!DOCTYPE html>
<html>
    <head>
        <meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>{$title}</title>
        <style>
            body { font-family: {$fontFamily}; background-color: {$bgColor}; color: {$textColor}; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
            .message-card { background-color: {$formBg}; padding: 40px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 600px; width: 90%; text-align: center; }
            h1 { color: {$primaryColor}; margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <div class='message-card'>
            <h1>{$title}</h1>
            <div>{$message}</div>
        </div>
    </body>
</html>";
        sugar_cleanup(true);
    }

    /** 
     * Method to send an email based on a template 
     * 
     * @param string $toAddress Recipient's email address. 
     * @param string $templateId ID of the mail template to use. 
     * @param ExecutionContext $context The execution context of the form. 
     * @param ?SugarBean $parentBeanForArchive (Optional) Parent bean to archive mail. 
     * @param array $customVars (Optional) Key-Value array to replace custom macros in subject and body.
     * @throws \Exception If there are errors in the submission or in the template. 
     */
    public static function sendTemplateEmail(
        string $toAddress, 
        string $templateId, 
        ExecutionContext $context, 
        ?SugarBean $parentBeanForArchive = null,
        array $customVars = []
    ): void 
    {
        // Load the email template
        /** @var EmailTemplate $emailTemplate */
        $emailTemplate = BeanFactory::getBean('EmailTemplates', $templateId);
        if (!$emailTemplate) {
            throw new \Exception("Email template not found: '{$templateId}'.");
        }

        // Get attachments from the template
        $attachments = $emailTemplate->getAttachments() ?: [];


        // Select one consistent bean per module for the template parser.
        $beansForTemplate = self::selectBeansForTemplate($context, $parentBeanForArchive);

        // Parse the email template using all relevant beans
        require_once 'SticInclude/Utils.php';
        $parsedOutput = SticUtils::parseEmailTemplate($templateId, $beansForTemplate);
        if (empty($parsedOutput)) {
            throw new \Exception("Email template empty after parsing: '{$templateId}'.");
        }
        
        $subject = $parsedOutput['subject'] ?? '';
        $bodyHtml = $parsedOutput['body_html'] ?? '';
        $bodyText = $parsedOutput['body'] ?? '';
        // Determine final body and decode HTML entities safely
        $body = $bodyHtml;
        if (!empty($bodyHtml)) {
            $body = html_entity_decode($bodyHtml, ENT_QUOTES, 'UTF-8');
        } else {
            $body = nl2br(html_entity_decode($bodyText, ENT_QUOTES, 'UTF-8'));
        }

        // Replace custom macros in subject and body
        foreach ($customVars as $macro => $replacement) {
            $subject = str_replace($macro, $replacement, $subject);
            $body = str_replace($macro, $replacement, $body);
        }

        // Initialize the mailer
        require_once 'include/SugarPHPMailer.php';
        $mailer = new SugarPHPMailer();
        $mailer->prepForOutbound();
        $mailer->setMailerForSystem();

        // Get the system email address
        $admin = BeanFactory::newBean('Administration');
        $admin->retrieveSettings();
        $systemFromAddress = $admin->settings['notify_fromaddress'] ?? '';
        $systemFromName = $admin->settings['notify_fromname'] ?? '';
        if (empty($systemFromAddress)) {
            throw new \Exception("System email address not configured.");
        }

        $mailer->From = $systemFromAddress;
        $mailer->FromName = $systemFromName;

        // Add recipient and content
        $mailer->addAddress($toAddress);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->isHTML(true); 
        $mailer->CharSet = 'UTF-8';

        // Process and add attachments
        $mailer->handleAttachments($attachments);

        // Send the email
        if (!$mailer->send()) {
            throw new \Exception("Error sending email to {$toAddress}: " . $mailer->ErrorInfo);
        }

        // After sending, archive the email in the CRM
        // If the parent is not specified, we use the context
        if ($parentBeanForArchive != null) {
            try {
                self::archiveEmail($subject, $body, $systemFromAddress, $toAddress, $parentBeanForArchive, $attachments);
            } catch (\Exception $e) {
                // If the archive fails, we do not stop the process but we record it in the log
                $GLOBALS['log']->error('Line '.__LINE__.': '.__METHOD__.':  Email sent but error archiving: ' . $e->getMessage());
            }
        }
    }

    /**
     * Selects one bean per module for email template parsing.
     *
     * The recipient/parent bean has highest priority. Grouped executions use
     * only modifications from the active instance, with scalar modifications
     * as a fallback for modules that have no exact instance match. Scalar
     * executions preserve the legacy first-bean-per-module behavior and never
     * import indexed beans from an unrelated instance.
     *
     * @param ExecutionContext $context
     * @param ?SugarBean $parentBeanForArchive
     * @return SugarBean[]
     */
    private static function selectBeansForTemplate(ExecutionContext $context, ?SugarBean $parentBeanForArchive): array
    {
        // STIC-Custom OC - 20261127 - Keep email template beans in the active instance scope
        $beansForTemplate = [];
        $loadedModules = [];
        $addBean = function (?SugarBean $bean) use (&$beansForTemplate, &$loadedModules): bool {
            $moduleDir = $bean?->module_dir ?? null;
            if (!is_string($moduleDir) || $moduleDir === '' || isset($loadedModules[$moduleDir])) {
                return false;
            }
            $beansForTemplate[] = $bean;
            $loadedModules[$moduleDir] = true;
            return true;
        };

        // The parser lets later beans overwrite macros from the same module,
        // so the recipient and response keep priority over action results.
        $addBean($parentBeanForArchive);
        $addBean($context->responseBean);

        $activeInstanceKey = $context->getInstanceIndexKey();
        $instanceCandidates = [];
        $scalarCandidates = [];
        foreach ($context->actionResults as $result) {
            foreach ($result->modifiedBeans as $modBean) {
                if ($modBean->modificationType === BeanModificationType::METADATA) {
                    continue;
                }

                $moduleName = $modBean->moduleName;
                if ($moduleName === '' || isset($loadedModules[$moduleName])) {
                    continue;
                }

                if ($modBean->instanceIndex === null) {
                    $scalarCandidates[$moduleName][] = $modBean;
                } elseif ($activeInstanceKey !== null && $modBean->instanceIndex === $activeInstanceKey) {
                    $instanceCandidates[$moduleName][] = $modBean;
                }
            }
        }

        $addCandidates = function (array $candidates) use (&$addBean, &$loadedModules): void {
            foreach ($candidates as $moduleName => $moduleCandidates) {
                if (isset($loadedModules[$moduleName])) {
                    continue;
                }
                foreach ($moduleCandidates as $candidate) {
                    $loadedBean = $candidate->getBean();
                    if ($loadedBean && $addBean($loadedBean)) {
                        break;
                    }
                }
            }
        };

        if ($activeInstanceKey !== null) {
            $addCandidates($instanceCandidates);
        }
        $addCandidates($scalarCandidates);

        return $beansForTemplate;
        // END STIC-Custom OC
    }

    /** 
     * Archive the email sent as a record in the Emails module, linked to the parent bean. 
     * It also duplicates email attachments. 
     * 
     * @param string $subject The subject of the mail. 
     * @param string $body The body of the email in HTML. 
     * @param string $from The sender's email address. 
     * @param string $to The recipient's email address. 
     * @param SugarBean $parentBean The bean to which the archived mail will be linked. 
     * @param array $attachments List of Note objects that represent the original attachments. 
     * @throws \Exception If there is an error during the archiving process. 
     */
    private static function archiveEmail(string $subject, string $body, string $from, string $to, SugarBean $parentBean, array $attachments): void
    {
        /** @var Email $emailBean */
        $emailBean = BeanFactory::newBean('Emails');

        // Basic data
        $emailBean->name = $subject;
        $emailBean->date_sent_received = TimeDate::getInstance()->nowDb();
        $emailBean->type = 'out';
        $emailBean->status = 'sent';
        $emailBean->assigned_user_id = $GLOBALS['current_user']->id ?? '1';

        // Addresses
        $emailBean->from_addr = $from;
        $emailBean->to_addrs = $to;

        // Content
        $emailBean->description = strip_tags($body);
        $emailBean->description_html = $body;

        // Relationship with parent bean
        $emailBean->parent_type = $parentBean->module_dir;
        $emailBean->parent_id = $parentBean->id;

        // Email saving
        $emailBean->save();

        // Link email to parent bean
        if ($parentBean->load_relationship('emails')) {
            $parentBean->emails->add($emailBean->id);
        }

        // Duplication of attachments
        foreach ($attachments as $originalNote) {
            $newNote = BeanFactory::newBean('Notes');
            $newNote->id = create_guid();
            $newNote->new_with_id = true;

            // Link with archived email
            $newNote->parent_id = $emailBean->id;
            $newNote->parent_type = 'Emails';

            // Copy the original Note properties
            $newNote->name = $originalNote->name;
            $newNote->filename = $originalNote->filename;
            $newNote->file_mime_type = $originalNote->file_mime_type;
            
            // Copy the physical file
            $source = "upload://{$originalNote->id}";
            $dest = "upload://{$newNote->id}";

            if (file_exists($source) && copy($source, $dest)) {
                $newNote->save();
            } else {
                $GLOBALS['log']->warn('Line '.__LINE__.': '.__METHOD__.":  Cannot copy attachment file from {$source} to {$dest}.");
            }
        }
    }


    /** 
     * Converts a hexadecimal color to its RGB representation. 
     * @param string $hex The color in hexadecimal format (eg: "#FF5733" or "FF5733"). 
     * @return string The color in RGB format separated by commas (eg: "255, 87, 51"). 
     */
    public static function hex2rgb(string $hex): string 
    {
        $hex = str_replace("#", "", $hex);
    
        if (strlen($hex) == 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } else {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        }
        
        return "{$r}, {$g}, {$b}"; // Returns "255, 87, 51"
    }

    /**
     * Calculates whether the text should be black or white according to the YIQ formula for a background color.
     * @param string $hexColor The background color in hexadecimal format (e.g., '#ff0000' or '#f00')
     * @return string '#000000' when the background is light, '#ffffff' when it is dark
     */
    public static function getContrastColor(string $hexColor): string
    {
        $hexColor = str_replace("#", "", $hexColor);

        if (strlen($hexColor) == 3) {
            $r = hexdec(substr($hexColor, 0, 1) . substr($hexColor, 0, 1));
            $g = hexdec(substr($hexColor, 1, 1) . substr($hexColor, 1, 1));
            $b = hexdec(substr($hexColor, 2, 1) . substr($hexColor, 2, 1));
        } else {
            $r = hexdec(substr($hexColor, 0, 2));
            $g = hexdec(substr($hexColor, 2, 2));
            $b = hexdec(substr($hexColor, 4, 2));
        }

        // YIQ Luminosity Formula
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        // Dark background (< 128) gets white text, light background gets black text
        return ($yiq >= 128) ? '#000000' : '#ffffff';
    }
    /**
     * Calculates the YIQ luminosity of a hexadecimal color.
     * @param string $hexColor The color in hexadecimal format (e.g., '#ff0000' or '#f00')
     * @return float The YIQ value (0 = black, 255 = white)
     */
    public static function getYiq(string $hexColor): float
    {
        $hexColor = str_replace('#', '', $hexColor);

        if (strlen($hexColor) == 3) {
            $r = hexdec(substr($hexColor, 0, 1) . substr($hexColor, 0, 1));
            $g = hexdec(substr($hexColor, 1, 1) . substr($hexColor, 1, 1));
            $b = hexdec(substr($hexColor, 2, 1) . substr($hexColor, 2, 1));
        } else {
            $r = hexdec(substr($hexColor, 0, 2));
            $g = hexdec(substr($hexColor, 2, 2));
            $b = hexdec(substr($hexColor, 4, 2));
        }

        // YIQ Luminosity Formula
        return (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    }

    /**
     * Darkens a hexadecimal color by mixing it with a given percentage of black.
     * @param string $hex The color in hexadecimal format (e.g., '#FF5733' or '#F57')
     * @param int $percent Percentage of black to mix in (e.g., 10 to darken by 10%)
     * @return string The darkened color in hexadecimal format (e.g., '#e64d2e')
     */
    public static function darkenColor(string $hex, int $percent): string
    {
        $hex = str_replace('#', '', $hex);

        if (strlen($hex) == 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } else {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        }

        $factor = max(0, min(100, $percent)) / 100;

        return sprintf('#%02x%02x%02x', (int) round($r * (1 - $factor)), (int) round($g * (1 - $factor)), (int) round($b * (1 - $factor)));
    }

    /** 
     * Parse a link in Markdown format [text](url) and convert it to an HTML anchor tag.
     * We allow a whitelist of URL schemes (http, https, mailto, tel, sms) and also relative links or anchors starting with /, ? or #.
     * For security reasons, all links will have target="_blank" and rel="noopener noreferrer" to prevent tabnabbing. 
     * @param string $text The text to parse 
     * @return string The parsed text (in html) 
     */
    public static function parseAnchorMarkdown(string $text): string {
        if (empty($text)) return '';

        // Whitelist: we allow http://, https://, mailto:, tel:, sms:
        // We also allow relative links or anchors that start with /, ? or #.
        $pattern = '/\[([^\]]+)\]\(((?:https?:\/\/|mailto:|tel:|sms:|[#\/\?])[^\)]+)\)/i';
        $replacement = '<a href="$2" target="_blank" rel="noopener noreferrer" class="awf-link" title="$1">$1</a>';
        
        $html = preg_replace($pattern, $replacement, $text);

        return nl2br($html);
    }

    /**
     * Preprocesses form data to fill in missing boolean/checkbox fields with '0'.
     * Browsers do not send unchecked checkboxes in POST data, so they are absent from formData.
     * Without this preprocessing, conditions on boolean fields with value 'No' ('0') would fail
     * because the field would be null instead of '0'.
     * @param FormConfig $formConfig The form configuration containing field definitions
     * @param array $formData The submitted form data (passed by reference to be modified)
     */
    public static function fillMissingBooleanFields(FormConfig $formConfig, array &$formData): void {
        foreach ($formConfig->data_blocks as $dataBlock) {
            // Enclosed blocks are filled with their loop owner.
            if (!empty($dataBlock->group_root)) {
                $rootBlock = $formConfig->data_blocks[$dataBlock->group_root] ?? null;
                if ($rootBlock && $rootBlock->getLoopDepth() >= 1) {
                    continue;
                }
            }

            // Fill every grouped instance recursively.
            if ($dataBlock->getLoopDepth() >= 1) {
                // Include all descendants.
                $blocksInGroup = array_merge([$dataBlock], $formConfig->getGroupDescendants($dataBlock));
                foreach (['', '_detached_'] as $prefix) {
                    foreach ($blocksInGroup as $blockInGroup) {
                        $blockKey = $prefix . $blockInGroup->name;
                        if (!is_array($formData[$blockKey] ?? null)) continue;
                        self::fillMissingBooleansRecursive($blockInGroup, $formData, $blockKey, []);
                    }
                }
                continue;
            }

            foreach ($dataBlock->fields as $field) {
                if ($field->value_type === DataBlockFieldValueType::FIXED
                    || $field->type_field === DataBlockFieldType::FIXED) {
                    continue;
                }

                if ($field->type === 'bool' || $field->type === 'checkbox' || in_array($field->subtype_in_form, ['select_checkbox', 'select_switch'])) {
                    $phpKey = $field->getPhpKey();
                    if (!isset($formData[$phpKey])) {
                        $formData[$phpKey] = '0';
                    }
                }
            }
        }
    }

    /** Fills missing grouped booleans with '0' at every instance leaf. */
    private static function fillMissingBooleansRecursive(FormDataBlock $blockInGroup, array &$formData, string $blockKey, array $indexes): void {
        $node = &$formData[$blockKey];
        foreach ($indexes as $idx) {
            if (!is_array($node)) return;
            $node = &$node[$idx];
        }
        if (!is_array($node)) return;

        $blockDepth = $blockInGroup->getLoopDepth();
        $isLeafLevel = count($indexes) >= $blockDepth;
        if (!$isLeafLevel) {
            // Intermediate level: recurse into each int-keyed sub-row
            foreach (array_keys($node) as $idx) {
                if (!is_int($idx)) continue;
                self::fillMissingBooleansRecursive($blockInGroup, $formData, $blockKey, array_merge($indexes, [$idx]));
            }
            return;
        }

        foreach ($blockInGroup->fields as $field) {
            if ($field->value_type === DataBlockFieldValueType::FIXED
                || $field->type_field === DataBlockFieldType::FIXED) continue;
            if ($field->type !== 'bool' && $field->type !== 'checkbox' && !in_array($field->subtype_in_form, ['select_checkbox', 'select_switch'])) continue;
            $isUnlinked = $field->type_field === DataBlockFieldType::UNLINKED;
            if (str_starts_with($blockKey, '_detached_') !== $isUnlinked) continue;
            if (!isset($node[$field->name])) {
                $node[$field->name] = '0';
            }
        }
    }

    /**
     * Evaluates an array of conditions against the provided form data.
     * Pure and context-free: used by standalone validations and scalar checks.
     * 
     * @param FormCondition[]|null $conditions Array of condition DTOs (field_name, operator, value)
     * @param array $formData Raw submitted form data
     * @param string $logicalOperator 'AND' or 'OR'
     * @return bool True if all conditions are met or if no conditions exist, false otherwise
     */
    public static function evaluateConditions(?array $conditions, array $formData, string $logicalOperator = 'AND'): bool {
        if (empty($conditions)) {
            return true;
        }

        $results = [];

        foreach ($conditions as $cond) {
            if (empty($cond->field_name)) {
                continue; // Prevent errors if an empty condition slipped through
            }

            $submittedValue = self::extractScalarFieldValue($cond->field_name, $formData);
            $results[] = self::compareConditionValue($cond, $submittedValue);
        }

        if (empty($results)) {
            return true;
        }

        return ($logicalOperator === 'OR') ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    /**
     * Evaluates a single condition against a submitted value.
     * Strictly enforces Three-Valued Logic: null represents a non-existent field
     * (e.g. from an unactivated optional block or out-of-bounds instance).
     *
     * @param FormCondition $cond
     * @param mixed $submittedValue Value from form data or null if non-existent
     * @return bool
     */
    private static function compareConditionValue($cond, $submittedValue): bool {
        $operator = $cond->operator ?? 'Equal_To';
        $expectedValue = $cond->value ?? '';
        $fieldExists = ($submittedValue !== null);

        // 1. Non-existent field guard (unactivated optional block or missing key)
        if (!$fieldExists) {
            // Only explicit emptiness assertions can evaluate to true on absent fields
            if ($operator === 'Is_Empty' || $operator === 'Empty') {
                return true;
            }
            // Content assertions (Equal_To, Not_Equal_To, >, <, Contains, Not_Empty) MUST fail
            return false;
        }

        // 2. Multiselect / Array handling
        if (is_array($submittedValue)) {
            switch ($operator) {
                case 'Equal_To':
                case 'Contains':
                    return in_array($expectedValue, $submittedValue);
                case 'Not_Equal_To':
                case 'Not_Contains':
                    return !in_array($expectedValue, $submittedValue);
                case 'Is_Empty':
                case 'Empty':
                    return empty($submittedValue);
                case 'Not_Empty':
                    return !empty($submittedValue);
                default:
                    return false;
            }
        }

        // 3. Scalar comparisons
        $strActual = (string)$submittedValue;
        $strExpected = (string)$expectedValue;

        switch ($operator) {
            case 'Equal_To':
                return $strActual === $strExpected;

            case 'Not_Equal_To':
                return $strActual !== $strExpected;

            case 'Greater_Than':
                return is_numeric($submittedValue) && is_numeric($expectedValue) 
                    && ((float)$submittedValue > (float)$expectedValue);

            case 'Less_Than':
                return is_numeric($submittedValue) && is_numeric($expectedValue) 
                    && ((float)$submittedValue < (float)$expectedValue);

            case 'Greater_Than_Or_Equal_To':
                return is_numeric($submittedValue) && is_numeric($expectedValue) 
                    && ((float)$submittedValue >= (float)$expectedValue);

            case 'Less_Than_Or_Equal_To':
                return is_numeric($submittedValue) && is_numeric($expectedValue) 
                    && ((float)$submittedValue <= (float)$expectedValue);

            case 'Contains':
                return $strExpected !== '' && str_contains($strActual, $strExpected);

            case 'Not_Contains':
                return $strExpected !== '' && !str_contains($strActual, $strExpected);

            case 'Starts_With':
                return $strExpected !== '' && str_starts_with($strActual, $strExpected);

            case 'Ends_With':
                return $strExpected !== '' && str_ends_with($strActual, $strExpected);

            case 'Is_Empty':
            case 'Empty':
                return $strActual === '';

            case 'Not_Empty':
                return $strActual !== '';

            default:
                return false;
        }
    }

    /**
     * True when any condition references a field of a repeatable/optional group (loop-depth >= 1).
     */
    public static function hasInstanceBoundConditions(?array $conditions, FormConfig $formConfig): bool {
        if (empty($conditions)) {
            return false;
        }
        foreach ($conditions as $cond) {
            if (empty($cond->field_name)) continue;
            $block = self::resolveConditionBlock($cond->field_name, $formConfig);
            if ($block !== null && $block->getLoopDepth() >= 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Evaluates the SCALAR part of the conditions (fields outside any
     * repeatable/optional group).
     *
     * @param FormCondition[]|null $conditions
     * @param FormConfig $formConfig
     * @param array $formData
     * @param string $logicalOperator 'AND' or 'OR'
     * @return bool
     */
    public static function evaluateScalarConditions(?array $conditions, FormConfig $formConfig, array $formData, string $logicalOperator = 'AND'): bool {
        if (empty($conditions)) {
            return true;
        }

        $results = [];

        foreach ($conditions as $cond) {
            if (empty($cond->field_name)) continue;
            $block = self::resolveConditionBlock($cond->field_name, $formConfig);
            
            // Skip instance-bound conditions: they are gated per instance
            if ($block !== null && $block->getLoopDepth() >= 1) {
                continue;
            }

            $submittedValue = $block !== null
                ? self::resolveConditionFieldValue($cond, $formConfig, $formData, [])
                : self::extractScalarFieldValue($cond->field_name, $formData);
            $results[] = self::compareConditionValue($cond, $submittedValue);
        }

        // If all conditions are instance-bound, the scalar gate is satisfied
        if (empty($results)) {
            return true;
        }

        return ($logicalOperator === 'OR') ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    /**
     * Evaluates conditions for a specific instance index vector.
     * Group fields are navigated in the POST matrix; scalar fields are read from global data.
     *
     * @param FormCondition[]|null $conditions
     * @param FormConfig $formConfig
     * @param array $formData
     * @param array $instanceIndexes Current loop index stack ([i1, i2])
     * @param string $logicalOperator 'AND' or 'OR'
     * @return bool
     */
    public static function evaluateConditionsForInstance(?array $conditions, FormConfig $formConfig, array $formData, array $instanceIndexes = [], string $logicalOperator = 'AND'): bool {
        if (empty($conditions)) {
            return true;
        }

        $results = [];

        foreach ($conditions as $cond) {
            if (empty($cond->field_name)) continue;
            $submittedValue = self::resolveConditionFieldValue($cond, $formConfig, $formData, $instanceIndexes);
            $results[] = self::compareConditionValue($cond, $submittedValue);
        }

        if (empty($results)) {
            return true;
        }

        return ($logicalOperator === 'OR') ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    /**
     * Resolves the block referenced by a condition field name ("Block.field" or "_detached.Block.field").
     */
    private static function resolveConditionBlock(string $fieldName, FormConfig $formConfig): ?FormDataBlock {
        $clean = str_starts_with($fieldName, '_detached.') ? substr($fieldName, 10) : $fieldName;
        $dotPos = strpos($clean, '.');
        if ($dotPos === false) return null;
        $blockName = substr($clean, 0, $dotPos);
        foreach ($formConfig->data_blocks as $block) {
            if ($block->name === $blockName) return $block;
        }
        return null;
    }

    /**
     * Safely extracts a scalar value from formData supporting dot and underscore formats,
     * including unlinked (_detached) fields. Returns null if key does not exist.
     */
    private static function extractScalarFieldValue(string $fieldName, array $formData): mixed {
        $phpKey = str_replace('.', '_', $fieldName);

        if (array_key_exists($phpKey, $formData)) {
            return $formData[$phpKey];
        }
        if (array_key_exists($fieldName, $formData)) {
            return $formData[$fieldName];
        }

        // If field was defined without _detached. prefix but stored with it
        $detachedKey = '_detached_' . $phpKey;
        if (array_key_exists($detachedKey, $formData)) {
            return $formData[$detachedKey];
        }

        return null;
    }

    /**
     * Reads the submitted value of a condition field, resolving instance-aware
     * POST paths for fields inside groups (Block[i1]...[field]).
     * Duck-typed like compareConditionValue(): conditions may be FormCondition
     * DTOs (production) or plain objects (tests), and a strict type hint here
     * would make the caller fatally fail and - since executeFlow catches
     * \Throwable - turn into a silent form error instead of a skip.
     */
    private static function resolveConditionFieldValue($cond, FormConfig $formConfig, array $formData, array $instanceIndexes = []) {
        $block = self::resolveConditionBlock($cond->field_name, $formConfig);

        // Scalar block: read directly from flat formData
        if ($block === null || $block->getLoopDepth() === 0) {
            return self::extractScalarFieldValue($cond->field_name, $formData);
        }

        $depth = $block->getLoopDepth();
        $indexes = array_slice($instanceIndexes, 0, $depth);
        while (count($indexes) < $depth) {
            $indexes[] = 0;
        }
        
        $rawField = str_starts_with($cond->field_name, '_detached.') 
            ? substr($cond->field_name, 10) 
            : $cond->field_name;
        $fieldName = substr($rawField, strpos($rawField, '.') + 1);

        $fieldDef = $block->fields[$fieldName] ?? null;
        if ($fieldDef !== null && $fieldDef->value_type === DataBlockFieldValueType::FIXED) {
            return $fieldDef->value;
        }
        $isDetached = ($fieldDef !== null && $fieldDef->type_field === DataBlockFieldType::UNLINKED);
        $blockKey = ($isDetached ? '_detached_' : '') . $block->name;

        if (!isset($formData[$blockKey]) || !is_array($formData[$blockKey])) {
            return null;
        }

        $node = $formData[$blockKey];
        foreach ($indexes as $index) {
            if (!is_array($node) || !array_key_exists($index, $node)) {
                return null;
            }
            $node = $node[$index];
        }

        if (!is_array($node) || !array_key_exists($fieldName, $node)) {
            return null;
        }

        return $node[$fieldName];
    }

    /**
     * Rebuilds the ExecutionContext from a Deferred Ticket.
     * Shared between ReturnHandler and WebhookHandler to avoid code duplication.
     *
     * @param stic_AWF_Deferred_Tickets $ticket The deferred ticket with context_data
     * @return ExecutionContext The reconstructed execution context
     * @throws Exception If the response, form or configuration cannot be found
     */
    public static function rebuildContextFromTicket(stic_AWF_Deferred_Tickets $ticket): ExecutionContext
    {
        $responseBean = BeanFactory::getBean('stic_AWF_Responses', $ticket->stic_awf_responses_id_c);
        if (empty($responseBean) || empty($responseBean->id)) {
            throw new Exception("Response not found for ticket ID={$ticket->id}");
        }

        $responseBean->load_relationship('stic_69c1s_responses');
        $formId = null;
        if (!empty($responseBean->stic_69c1s_responses)) {
            $relatedForms = $responseBean->stic_69c1s_responses->getBeans();
            if (!empty($relatedForms)) {
                $formBeanRel = reset($relatedForms);
                $formId = $formBeanRel->id;
            }
        }

        if (empty($formId)) {
            global $db;
            $safeResponseId = $db->quote($responseBean->id);
            $result = $db->query("SELECT stic_awf_forms_stic_awf_responsesforms_ida AS form_id
                                  FROM stic_awf_forms_stic_awf_responses_c
                                  WHERE stic_awf_forms_stic_awf_responsesresponses_idb = '{$safeResponseId}'
                                  AND deleted = 0 LIMIT 1");
            $row = $db->fetchByAssoc($result);
            $formId = $row['form_id'] ?? null;
        }

        if (empty($formId)) {
            throw new Exception("Cannot determine form ID for response={$responseBean->id}");
        }

        $formBean = BeanFactory::getBean('stic_AWF_Forms', $formId);
        if (empty($formBean) || empty($formBean->id)) {
            throw new Exception("Form not found. ID={$formId}");
        }

        $jsonConfig = html_entity_decode($formBean->configuration ?? '', ENT_QUOTES, 'UTF-8');
        $configData = json_decode($jsonConfig, true);
        if (!$configData) {
            throw new Exception("Invalid form configuration for form ID={$formId}");
        }
        $formConfig = FormConfig::fromJsonArray($configData);

        $payload = $responseBean->raw_payload ?? '';
        while (strpos($payload, '&quot;') !== false || strpos($payload, '&amp;') !== false) {
            $payload = html_entity_decode($payload, ENT_QUOTES, 'UTF-8');
        }
        $formData = json_decode($payload, true) ?: [];

        $context = new ExecutionContext(
            $formBean->id,
            $responseBean->id,
            $formData,
            $formConfig,
            null,
            $responseBean->assigned_user_id,
            $responseBean
        );

        $deferredContext = DeferredContextData::fromJson($ticket->context_data);
        $context->deferredContext = $deferredContext;
        $deferredContext->restoreUploadedFiles($context);

        // Datablock references to beans (see applyDeferredBlockReferences)
        self::applyDeferredBlockReferences($context, $deferredContext);

        return $context;
    }

    /**
     * Restores the data block bean references captured in a deferred ticket's
     * context snapshot. Standalone blocks use the plain block id key; group
     * members (optional/repeatable) use "blockId@index" keys (one per resolved
     * instance) so per-instance deferred flows can address the exact record of
     * each instance. The ticket's own loop-index stack scopes the resumed flow
     * to the instance the ticket belongs to.
     */
    public static function applyDeferredBlockReferences(ExecutionContext $context, DeferredContextData $deferredContext): void
    {
        foreach ($deferredContext->blockReferences as $refKey => $beanId) {
            $index = null;
            $blockId = $refKey;
            if (strpos($refKey, '@') !== false) {
                [$blockId, $index] = explode('@', $refKey, 2);
            }
            $block = $context->formConfig->data_blocks[$blockId] ?? null;
            if ($block === null) {
                continue;
            }
            if ($index === null && $block->getLoopDepth() > 0) {
                // Legacy snapshot: looped members without an index key cannot
                // be restored (the instance they belong to is unknown).
                continue;
            }
            $block->setBeanReference($beanId, $index);
        }
        if (!empty($deferredContext->instanceIndexes)) {
            $context->setInstanceIndexes($deferredContext->instanceIndexes);
        }
    }

    /**
     * Aggregate all deferred tickets before marking a response as processed.
     * Pending work always keeps the response waiting.
     */
    public static function aggregateDeferredResponseStatus(array $ticketStatuses, string $fallbackStatus): string
    {
        $statuses = array_values(array_unique(array_map(
            fn ($status) => strtolower(trim((string)$status)),
            $ticketStatuses
        )));
        if (empty($statuses)) {
            return $fallbackStatus;
        }

        $activeStatuses = ['pending', 'processing'];
        $failedStatuses = ['failed', 'cancelled'];
        $successStatuses = ['resolved', 'processed'];

        if (array_intersect($activeStatuses, $statuses)) {
            return 'awaiting_action';
        }
        if (array_intersect($failedStatuses, $statuses)) {
            return 'error';
        }
        if (array_diff($statuses, $successStatuses)) {
            return 'awaiting_action';
        }
        return 'processed';
    }

    /** 
     * Recalculates and persists the response status from all its deferred tickets. 
     */
    public static function syncResponseDeferredStatus(?SugarBean $responseBean, string $fallbackStatus): void
    {
        if (!$responseBean || empty($responseBean->id)) {
            return;
        }

        $db = DBManagerFactory::getInstance();
        $safeResponseId = $db->quote($responseBean->id);
        $result = $db->query(
            "SELECT status FROM stic_awf_deferred_tickets
             WHERE stic_awf_responses_id_c = '{$safeResponseId}' AND deleted = 0"
        );
        $statuses = [];
        while (($row = $db->fetchByAssoc($result)) !== false && $row !== null) {
            $statuses[] = $row['status'] ?? '';
        }

        $newStatus = self::aggregateDeferredResponseStatus($statuses, $fallbackStatus);
        if ($responseBean->status !== $newStatus) {
            $responseBean->is_automated_save = true;
            $responseBean->status = $newStatus;
            $responseBean->save();
        }
    }

    /**
     * Extract an indexed map [block_id => bean_id] of all data blocks
     * that have already been successfully saved in the current thread.
     */
    public static function extractBlockReferences(ExecutionContext $context): array
    {
        $blockReferences = [];
        foreach ($context->formConfig->data_blocks as $bId => $b) {
            // This legacy map includes only scalar, ungrouped blocks.
            if ($b->isRepeatable() || !empty($b->group_root)) {
                continue;
            }
            if ($b->getBeanReference() !== null) {
                $blockReferences[$bId] = $b->getBeanReference()->beanId;
            }
        }
        return $blockReferences;
    }

    /**
     * Resumes a deferred flow (success or error) from the context_data stored in the ticket.
     * Implements strict idempotency checks and safety guards for CLI (Cron) environments.
     * Looks up the flow by flow_success_id / flow_error_id, executes it via
     * ServerActionFlowExecutor, and calls performTerminal() if the last action is ITerminalAction.
     *
     * @param ExecutionContext $context The execution context
     * @param array $contextData The context_data from the ticket (must contain flow_success_id / flow_error_id)
     * @param bool $isSuccess Whether to execute the success or error flow
     * @return ?ActionResult Null if no flow was configured, otherwise the last ActionResult from the flow
     */
    public static function resumeDeferredFlow(ExecutionContext $context, array $contextData, bool $isSuccess): ?ActionResult
    {
        $successFlowId = $contextData['flow_success_id'] ?? null;
        $errorFlowId = $contextData['flow_error_id']   ?? null;
        $flowId = $isSuccess ? $successFlowId : $errorFlowId;
        $flow = null;
        $errorFlow = null;

        if ($flowId !== null && $flowId !== '') {
            $flow = $context->formConfig->flows[$flowId] ?? null;
        }
        if ($errorFlowId !== null && $errorFlowId !== '') {
            $errorFlow =  $context->formConfig->flows[$errorFlowId] ?? null;
        }

        $isCli = (php_sapi_name() === 'cli');
        $ticketId = $contextData['ticket_id'] ?? null;
        /** @var stic_AWF_Deferred_Tickets $ticketBean */
        $ticketBean = !empty($ticketId) ? BeanFactory::getBean('stic_AWF_Deferred_Tickets', $ticketId) : null;

        // Check if the ticket has already been processed by a concurrent thread (e.g. Webhook)
        if ($ticketBean && $ticketBean->status === 'processed') {
            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": The sub-flow for this ticket has already been executed in the past. Delegating only the UI.");
            self::syncResponseDeferredStatus($context->responseBean, 'processed');

            // Delegate UI rendering directly to the flow executor safely
            if ($flow !== null && !$isCli) {
                $executor = new ServerActionFlowExecutor($context);
                $executor->executeTerminalActionOnly($flow);
            }

            return new ActionResult(ResultStatus::OK, null, "Already processed");
        }

        // Valid case: no sub-flow actions configured on this branch -> finalize ticket & sync response
        if ($flow === null || empty($flow->actions)) {
            if ($ticketBean) {
                if ($isSuccess && $ticketBean->status !== 'processed') {
                    $ticketBean->status = 'processed';
                    $ticketBean->save();
                } elseif (!$isSuccess && !in_array($ticketBean->status, ['failed', 'cancelled'], true)) {
                    $ticketBean->status = 'failed';
                    $ticketBean->save();
                }
            }
            self::syncResponseDeferredStatus($context->responseBean, $isSuccess ? 'processed' : 'error');
            return null;
        }

        $executor = new ServerActionFlowExecutor($context);

        // REGULAR EXECUTION: First time processing the data flow
        if ($isSuccess) {
            // Success flow execution
            $lastResult = $executor->executeFlow($flow, $errorFlow);
            $hasErrors = $lastResult->isError();
            if (!$hasErrors) {
                foreach ($context->actionResults as $res) {
                    if ($res->isError()) {
                        $hasErrors = true;
                        break;
                    }
                }
            }
            if (!$hasErrors) {
                if ($ticketBean && $ticketBean->status === 'resolved') {
                    $ticketBean->status = 'processed';
                    $ticketBean->save();
                }
                self::syncResponseDeferredStatus($context->responseBean, 'processed');
            } else {
                if ($ticketBean) {
                    $ticketBean->status = 'failed';
                    $ticketBean->save();
                }
                self::syncResponseDeferredStatus($context->responseBean, 'error');
            }
        } else {
            // Error flow execution
            $lastResult = $executor->executeFlow($flow);
            if ($ticketBean && !in_array($ticketBean->status, ['failed', 'cancelled'], true)) {
                $ticketBean->status = 'failed';
                $ticketBean->save();
            }
            self::syncResponseDeferredStatus($context->responseBean, 'error');
        }
        self::updateResponseExecutionLog($context);

        // CLI ENVIRONMENT PROTECTION FOR STANDARD FLOWS
        $lastAction = $lastResult->getAction();
        if ($lastAction instanceof ITerminalAction) {
            if (!$isCli) {
                try {
                    $lastAction->performTerminal($context, $lastResult);
                } catch (\Throwable $t) {
                    $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": resumeDeferredFlow: execution terminal crash: " . $t->getMessage());
                }
            } else {
                $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": resumeDeferredFlow: Skipping Terminal action '{$lastAction->getName()}' execution on CLI environment to prevent Cron hijacking.");
            }
        }

        return $lastResult;
    }

    public static function rebuildContextAndResumeDeferredFlow(stic_AWF_Deferred_Tickets $ticket)
    {
        $isCli = (php_sapi_name() === 'cli');
        try {
            $ticketStatus = $ticket->status ?? 'pending';
            $context = self::rebuildContextFromTicket($ticket);
            $deferredData = DeferredContextData::fromJson($ticket->context_data);
            $contextData = $deferredData->toArray();
            $isSuccess = ($ticketStatus === 'resolved' || $ticketStatus === 'processed');

            if ($isSuccess && $ticketStatus === 'processed' && !$isCli) {
                $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": The ticket has already been processed. Ticket ID: {$ticket->id}");
                self::syncResponseDeferredStatus($context->responseBean, 'processed');
                
                $customTitle = $context->deferredContext?->alreadyProcessedTitle;
                $customMsg = $context->deferredContext?->alreadyProcessedMessage;
                if (!empty($customTitle) || !empty($customMsg)) {
                    $title = $customTitle ?: translate('LBL_PARAM_ALREADY_PROCESSED_TITLE_DEFAULT', 'stic_AWF_Forms');
                    $msg = $customMsg ?: translate('LBL_PARAM_ALREADY_PROCESSED_TEXT_DEFAULT', 'stic_AWF_Forms');
                    self::renderGenericResponse($context->formConfig, $title, $msg);
                    return;
                }
            }

            $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": Executing deferred flow for ticket with status '$ticketStatus'. Ticket ID: {$ticket->id}");

            $lastResult = self::resumeDeferredFlow($context, $contextData, $isSuccess);
            if ($lastResult === null) {
                $GLOBALS['log']->info('Line ' . __LINE__ . ': ' . __METHOD__ . ": No sub-flow actions configured for ticket status '$ticketStatus'. Ticket ID: {$ticket->id}");
            }

            if (!$isCli) {
                // If no flow was configured, or the last action is not terminal (or terminal didn't exit), show a generic fallback page.
                if ($isSuccess) {
                    self::renderGenericResponseSuccess($context->formConfig); 
                } else {
                    $customTitle = $context->deferredContext?->expiredTitle;
                    $customMsg = $context->deferredContext?->expiredMessage;

                    if (!empty($customTitle) || !empty($customMsg)) {
                        $title = $customTitle ?: translate('LBL_ERROR_GENERIC_TITLE', 'stic_AWF_Responses');
                        $msg = $customMsg ?: translate('LBL_ERROR_GENERIC_MSG', 'stic_AWF_Responses');
                        self::renderGenericResponse($context->formConfig, $title, $msg);
                    } else {
                        self::renderGenericResponseError($context->formConfig);
                    }
                }
            }
        } catch (Exception $e) {
            $GLOBALS['log']->fatal('Line ' . __LINE__ . ': ' . __METHOD__ . ": exception: " . $e->getMessage());
            if (!$isCli) {
                self::renderGenericResponseError(null);
            }
        }
    }

    /**
    * Safely increments the form response execution log
    * with the results obtained in the execution context.
    */
    public static function updateResponseExecutionLog(ExecutionContext $context): void
    {
        if (empty($context->responseBean) || empty($context->actionResults)) {
            return;
        }

        // Retrieve the current state of the database
        $context->responseBean->retrieve($context->responseBean->id);
        $currentLog = $context->responseBean->execution_log ?? '';

        if ($context->deferredContext !== null) {
            $labelTitle = translate('LBL_EXECUTION_DEFERRED', 'stic_AWF_Responses');
            $parentActionText = $context->deferredContext->actionText ?? '';
            $header = "[" . date('Y-m-d H:i:s') . " - {$labelTitle}: {$parentActionText}]\n";
        } else {
            $header = "[" . date('Y-m-d H:i:s') . "]\n";
        }
        $newLogSegment = $header;
        $hasNewEntries = false;

        foreach ($context->actionResults as $result) {
            if ($result->isError()) {
                $icon = translate('LBL_EXECUTION_ITEM_ERROR', 'stic_AWF_Responses');
            } elseif ($result->isSkipped()) {
                $icon = translate('LBL_EXECUTION_ITEM_SKIPPED', 'stic_AWF_Responses');
            } elseif ($result->hasPendingDeferred()) {
                $icon = translate('LBL_EXECUTION_ITEM_DEFERRED', 'stic_AWF_Responses');
            } else {
                $icon = translate('LBL_EXECUTION_ITEM_OK', 'stic_AWF_Responses');
            }

            $actionName = $result->actionConfig->text ?? $result->actionConfig->name ?? 'Unknown Action';
            $newLogSegment .= "{$icon} {$actionName}";
            if (!empty($result->message)) {
                $newLogSegment .= ": " . $result->message;
            }
            $newLogSegment .= "\n";
            $hasNewEntries = true;
        }

        if ($hasNewEntries) {
            $context->responseBean->execution_log = $currentLog . (empty($currentLog) ? "" : "\n") . $newLogSegment;
            $context->responseBean->save();
        }
    }
        
}
