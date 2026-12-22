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
 * Service responsible for generating the HTML of the form based on its configuration, including styles and scripts.
 * It generates both the full HTML document (for standalone or iframe views) and just the form HTML (for embedding in other pages).
 * It also includes helper functions for generating CSS based on the form's theme, determining contrast colors, and defining icons for field subtypes.
 */
class FormHtmlGeneratorService {

    private $indent = 0;

    /**
     * Helper to check if a block has any renderable field
     */
    private static function blockHasRenderableFields(FormDataBlock $block): bool {
        foreach ($block->fields as $field) {
            if ($field->type_field === DataBlockFieldType::FIXED) continue;
            if ($field->type_in_form === 'hidden') continue;
            return true;
        }
        return false;
    }

    /**
     * Helper to check if a block has any input that must be emitted.
     * Hidden fields count because they still carry submitted values; fixed
     * fields do not because they are resolved from the form configuration.
     */
    private static function blockHasRenderableInputs(FormDataBlock $block): bool {
        foreach ($block->fields as $field) {
            if ($field->type_field === DataBlockFieldType::FIXED) continue;
            return true;
        }
        return false;
    }

    /**
     * Helper to check if a group has any renderable field
     */
    private static function groupHasRenderableFields(array $groupBlocks): bool {
        foreach ($groupBlocks as $b) {
            if (self::blockHasRenderableFields($b)) return true;
        }
        return false;
    }

    /**
     * Counts the visible inputs a section subtree actually draws in the form:
     * a whole block element contributes ALL its visible fields, an unbundled
     * field element contributes its own, and nested sections are walked too.
     * Fixed and hidden fields draw no input (same rule as
     * blockHasRenderableFields). Used to decide whether a group renders its
     * bare single-field representation for BOTH optional and repeatable.
     */
    private static function countContentSectionVisibleFields(FormLayoutSection $section, FormConfig $config): int {
        $count = 0;
        foreach ($section->elements as $el) {
            if ($el instanceof FormLayoutSection) {
                $count += self::countContentSectionVisibleFields($el, $config);
                continue;
            }
            if (!($el instanceof FormLayoutElement)) continue;
            $block = $config->data_blocks[$el->ref_id] ?? null;
            if (!$block) continue;
            if ($el->type === 'field') {
                $field = $block->fields[$el->field_name] ?? null;
                if ($field !== null && $field->type_field !== DataBlockFieldType::FIXED && $field->type_in_form !== 'hidden') $count++;
            } else if ($el->type === 'datablock') {
                foreach ($block->fields as $field) {
                    if ($field->type_field !== DataBlockFieldType::FIXED && $field->type_in_form !== 'hidden') $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Whether a block or any descendant has an input to emit. Unlike the
     * visible-field predicate, this includes hidden fields so their values are
     * not lost inside a group that renders for another visible member.
     */
    private static function groupSubtreeHasRenderableInputs(FormDataBlock $block, FormConfig $config): bool {
        if (self::blockHasRenderableInputs($block) || self::isServerDataOptionalGroup($block, $config)) return true;
        foreach ($config->getGroupChildren($block) as $child) {
            if (self::groupSubtreeHasRenderableInputs($child, $config)) return true;
        }
        return false;
    }

    /**
     * Server-data optional groups render one activation switch and no fields.
     * Nested optional/repeatable heads keep their own controls.
     */
    private static function isServerDataOptionalGroup(FormDataBlock $rootBlock, FormConfig $config): bool {
        if (!$rootBlock->isOptional() || $rootBlock->isRepeatable()) return false;
        $groupBlocks = array_merge([$rootBlock], $config->getGroupDescendants($rootBlock));
        if (self::groupHasRenderableFields($groupBlocks)) return false;
        foreach ($groupBlocks as $b) {
            // Nested heads own their activation or loop and cannot be collapsed.
            if ($b->id !== $rootBlock->id && ($b->isRepeatable() || $b->isOptional())) return false;
        }
        foreach ($groupBlocks as $b) {
            if (!empty($b->fields)) return true;
        }
        return false;
    }

    /** A group renders when it has visible fields or any server-data switch. */
    private static function groupHasRenderableContent(array $groupBlocks, FormConfig $config): bool {
        if (self::groupHasRenderableFields($groupBlocks)) return true;
        foreach ($groupBlocks as $block) {
            if (self::isServerDataOptionalGroup($block, $config)) return true;
        }
        return false;
    }

    /**
     * Generates the full HTML document (doctype, head, body).
     * For standalone or iframe views.
     * If you want to generate only the form HTML (for embedding in other pages), use the generateFormHtml method instead, 
     *   which generates only the wrapper div and its content, without head or body.
     * 
     * @param FormConfig $config The form configuration
     * @param string $formId The form ID, used for the wrapper div and CSS scoping
     * @param string $actionUrl The URL to which the form will submit
     * @param bool $isPreview Whether the form is being generated for preview (in the builder) or for actual use, to conditionally include preview-only elements
     * @return string The generated HTML document as a string
     */
    public function generate(FormConfig $config, string $formId, string $actionUrl, bool $isPreview = false): string {
        $this->indent = 0;
        $htmlRaw = "<!DOCTYPE html>" .$this->newLine();
        $htmlRaw .= "<html lang='es'>" .$this->newLine('+');
        {
            $htmlRaw .= "<head>" .$this->newLine('+');
            {
                $htmlRaw .= "<meta charset='UTF-8'>" .$this->newLine();
                $htmlRaw .= "<meta name='viewport' content='width=device-width, initial-scale=1.0'>" .$this->newLine();
                $title = htmlspecialchars($config->layout->web_title);
                if ($isPreview) {
                    $title = "(" . translate('LBL_PREVIEW_TEXT', 'stic_AWF_Forms') . ") " . $title;
                }
                $htmlRaw .= "<title>" . $title . "</title>" .$this->newLine();
        
                // External libraries (Bootstrap + Alpine)
                $htmlRaw .= '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">' .$this->newLine();
                $htmlRaw .= '<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>' .$this->newLine();
            }
            $htmlRaw .= "</head>" .$this->newLine('-');
            $htmlRaw .= "<body class='bg-light'>" .$this->newLine('+');
            {
                // Inject the form HTML
                $htmlRaw .= $this->generateFormHtml($config, $formId, $actionUrl, $isPreview);
            }
            $htmlRaw .= "</body>" .$this->newLine('-');
        }     
        $htmlRaw .= "</html>" .$this->newLine('-');

        return $htmlRaw;
    }


    /**
     * Generates only the form HTML (wrapper div and its content, without head or body).
     * For embedding in other pages.
     * If you want to generate the full HTML document (for standalone or iframe views), use the generate method instead,
     * which includes the doctype, head, and body tags.
     * 
     * @param FormConfig $config The form configuration
     * @param string $formId The form ID, used for the wrapper div and CSS scoping
     * @param string $actionUrl The URL to which the form will submit
     * @param bool $isPreview Whether the form is being generated for preview (in the builder) or for actual use, to conditionally include preview-only elements
     * @return string The generated HTML for the form as a string
     */
    public function generateFormHtml(FormConfig $config, string $formId, string $actionUrl, bool $isPreview): string {
        $layout = $config->layout;
       
        // Ensure Id is valid for CSS
        $wrapperId = 'stic-awf-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $formId);

        // Wrapper 
        $htmlRaw = "<div id='{$wrapperId}'>" .$this->newLine('+');
        {
            // Styles and Content
            $htmlRaw .= $this->generateCss($config, $wrapperId);
            $htmlRaw .= $this->generateBody($config, $wrapperId, $actionUrl, $isPreview);
            $htmlRaw .= $this->generateJs($config, $formId, $wrapperId);
        }
        $htmlRaw .= "</div>" .$this->newLine('-');

        return $htmlRaw;
    }


    /**
     * Generates the CSS styles for the form conditionally based on the elements it contains.
     * * @param FormConfig $config The full form configuration
     * @param string $wrapperId The ID of the wrapper div
     * @return string The generated CSS styles
     */
    private function generateCss(FormConfig $config, string $wrapperId): string {
        $layout = $config->layout;
        $theme = $layout->theme;
        $customCss = $this->decode($layout->custom_css);
        // Only the places that DERIVE numbers from the color need a validated
        // hex: hex2rgb() has no validation, so a stored theme holding "" or a
        // CSS name like "white" yields garbage (e.g. rgba(0, 0, 14, ...)) and
        // silently paints the wrong tones. The raw theme values are still used
        // as-is in the CSS custom properties, where CSS understands color names.
        $primaryRgb = stic_AWFUtils::hex2rgb($this->validThemeHex($theme->primary_color, '#0d6efd'));
        $btnTextColor = stic_AWFUtils::getContrastColor($this->validThemeHex($theme->primary_color, '#0d6efd'));
        // Tabs: the muted tones are derived from the theme text color so they
        // follow a dark theme (light grey) as well as the default light one.
        $textRgb = stic_AWFUtils::hex2rgb($this->validThemeHex($theme->text_color, '#212529'));
        $tabIdleText = "rgba({$textRgb}, 0.55)";      // inactive tab label
        $tabIdleBorder = "rgba({$textRgb}, 0.14)";    // inactive tab edge ("very light border")
        $tabHoverBorder = "rgba({$textRgb}, 0.32)";
        $tabHoverBg = "rgba({$textRgb}, 0.05)";
        // Accordion collapsed header: slightly different from the tabs — a
        // greyish idle surface that darkens on hover (the text tones are shared).
        $accIdleBg = "rgba({$textRgb}, 0.04)";
        $accHoverBg = "rgba({$textRgb}, 0.08)";
        // Soft action buttons: the label is a NEUTRAL grey (the body text color
        // lightened/darkened), NOT the accent color; only the tint/border carry
        // the primary/danger hue.
        $softBtnText = "rgba({$textRgb}, 0.7)";

        // Pre-calculation: Which icons and functionalities are actually being used?
        // Recursive walk of the layout tree: nested sections are traversed.
        $usedSubtypes = [];
        $hasCollapsible = false;
        $layoutBlocks = [];

        foreach ($layout->structure as $section) {
            $this->collectLayoutData($section, $config, $layoutBlocks, $hasCollapsible);
        }

        foreach ($layoutBlocks as $block) {
            foreach ($block->fields as $field) {
                $usedSubtypes[$field->subtype_in_form ?? 'text'] = true;
            }
        }

        // Grid and Base Variables
        $secCols   = intval($theme->sections_per_row ?? 1);
        $fieldCols = intval($theme->fields_per_row ?? 1);
        $secMinPx   = '200px'; 
        $fieldMinPx = '200px';

        $shadows = ['none' => 'none', 'sm' => '0 .125rem .25rem rgba(0,0,0,.075)', 'normal' => '0 .5rem 1rem rgba(0,0,0,.15)', 'lg' => '0 1rem 3rem rgba(0,0,0,.175)'];
        $shadowVal = $shadows[$theme->shadow_intensity] ?? $shadows['normal'];
        $fieldSpacing = $theme->field_spacing ?? '1rem';
        $sectionHeight = ($theme->equal_height_sections ?? true) ? '100%' : 'auto';
        $labelWeightVal = ($theme->label_weight_bold ?? false) ? '700' : '400';
        $submitWidthVal = ($theme->submit_full_width ?? false) ? '100%' : 'auto';

        // Input Style
        $inputStyle = $theme->input_style ?? 'standard';
        $inputCssProps = ""; $selectCssProps = ""; $inputFocusCssProps = ""; $floatingLabelFix = "";

        switch ($inputStyle) {
            case 'flat':
                $inputCssProps = "border-width: 0 0 1px 0; border-radius: 0; background-color: transparent; padding-left: 0;";
                $inputFocusCssProps = "box-shadow: none; border-bottom-width: 2px;";
                $floatingLabelFix = "background-color: transparent !important;";
                $selectCssProps = "background-position: right 0.75rem center;";
                break;
            case 'filled':
                $inputCssProps = "border-width: 0 0 1px 0; border-radius: 4px 4px 0 0; background-color: rgba(0,0,0, 0.04);";
                $inputFocusCssProps = "box-shadow: none; background-color: rgba(0,0,0, 0.06); border-bottom-width: 2px;";
                $floatingLabelFix = "background-color: transparent !important;";
                $selectCssProps = "background-position: right 0.75rem center;";
                break;
        }

        if ($inputCssProps !== "") $inputCssProps = "/* Text fields */\n#{$wrapperId} .form-control,\n#{$wrapperId} .form-select {\n{$inputCssProps}\n}\n";
        if ($selectCssProps !== "") $selectCssProps = "#{$wrapperId} .form-select { \n  {$selectCssProps}\n}\n";
        if ($floatingLabelFix !== "") $floatingLabelFix = "#{$wrapperId} .form-floating > .form-control:focus ~ label::after,\n#{$wrapperId} .form-floating > .form-control:not(:placeholder-shown) ~ label::after,\n#{$wrapperId} .form-floating > .form-select ~ label::after {\n{$floatingLabelFix}\n}\n";

        // Icon code is only injected if there are fields that require it.
        $iconRules = $this->getSvgIconsData($usedSubtypes);
        $iconCss = str_replace('%WRAPPER_ID%', $wrapperId, implode("\n", $iconRules));
        $chevronCss = $hasCollapsible ? $this->getChevronCss($wrapperId) : "";

        $browserIconFix = "";
        if (isset($usedSubtypes['date']) || isset($usedSubtypes['date_time']) || isset($usedSubtypes['date_datetime'])) {
            $browserIconFix = "\n/* Hide native Webkit icons */\n#{$wrapperId} .awf-icon-date::-webkit-calendar-picker-indicator, #{$wrapperId} .awf-icon-date-time::-webkit-calendar-picker-indicator, #{$wrapperId} .awf-icon-date-datetime::-webkit-calendar-picker-indicator { background: transparent; bottom: 0; color: transparent; cursor: pointer; height: auto; left: 75%; position: absolute; right: 0; top: 0; width: auto; z-index: 10; }\n#{$wrapperId} .awf-icon-date, #{$wrapperId} .awf-icon-date-time, #{$wrapperId} .awf-icon-date-datetime { position: relative; }\n";
        }
        $fileValidationFix = "\n/* Fix for file input validation in Bootstrap 5 without glow overlay */\n#{$wrapperId} .awf-field:has(input[type='file'].is-invalid) .form-control[readonly],\n#{$wrapperId} .was-validated .awf-field:has(input[type='file']:invalid) .form-control[readonly] { border-color: #dc3545 !important; box-shadow: none !important; }\n";

        $html = "<style>
#{$wrapperId} { --bs-primary: {$theme->primary_color}; --bs-primary-rgb: {$primaryRgb}; --bs-danger: #dc3545; --bs-danger-rgb: 220, 53, 69; --bs-body-bg: {$theme->form_bg_color}; --bs-body-color: {$theme->text_color}; --bs-border-color: {$theme->border_color}; --bs-border-radius: {$theme->border_radius_controls}px; --bs-body-font-family: {$theme->font_family}; --bs-btn-border-radius: {$theme->border_radius_controls}px; --awf-page-bg: {$theme->page_bg_color}; --awf-max-width: {$theme->form_width}; --awf-box-shadow: {$shadowVal}; --awf-border-width: {$theme->border_width}px; --awf-sec-cols: {$secCols}; --awf-sec-min-px: {$secMinPx}; --awf-field-cols: {$fieldCols}; --awf-field-min-px: {$fieldMinPx}; --awf-card-radius: {$theme->border_radius_container}px; --awf-field-spacing: {$fieldSpacing}; --awf-section-height: {$sectionHeight}; --awf-label-weight: {$labelWeightVal}; --awf-submit-width: {$submitWidthVal}; background-color: var(--awf-page-bg); font-family: var(--bs-body-font-family); color: var(--bs-body-color); font-size: {$theme->font_size}px; line-height: 1.5; padding: 2rem 1rem; min-height: 100vh; }
#{$wrapperId} .form-control, #{$wrapperId} .form-select, #{$wrapperId} .btn, #{$wrapperId} .input-group-text, #{$wrapperId} .form-check-input, #{$wrapperId} .form-check-label { font-size: 1em; }
#{$wrapperId} .form-control:focus, #{$wrapperId} .form-select:focus, #{$wrapperId} .form-check-input:focus { border-color: var(--bs-primary); box-shadow: 0 0 0 0.25rem rgba(var(--bs-primary-rgb), 0.25); }
#{$wrapperId} .form-check-input:checked { background-color: var(--bs-primary); border-color: var(--bs-primary); }
#{$wrapperId} .btn-primary { --bs-btn-bg: var(--bs-primary); --bs-btn-border-color: var(--bs-primary); --bs-btn-hover-bg: var(--bs-primary); --bs-btn-hover-border-color: var(--bs-primary); --bs-btn-color: {$btnTextColor}; --bs-btn-active-bg: var(--bs-primary); --bs-btn-active-border-color: var(--bs-primary); --bs-btn-focus-shadow-rgb: var(--bs-primary-rgb); color: var(--bs-btn-color); }
#{$wrapperId} .btn-primary:hover { filter: brightness(0.9); }
#{$wrapperId} .btn-primary:active, #{$wrapperId} .btn-primary.active { filter: brightness(0.85); background-color: var(--bs-primary) !important; border-color: var(--bs-primary) !important; }
#{$wrapperId} .btn-outline-primary { --bs-btn-bg: rgba(var(--bs-primary-rgb), 0.15); --bs-btn-color: {$softBtnText}; --bs-btn-border-color: rgba(var(--bs-primary-rgb), 0.25); --bs-btn-hover-color: {$btnTextColor}; --bs-btn-hover-bg: var(--bs-primary); --bs-btn-hover-border-color: var(--bs-primary); --bs-btn-active-color: {$btnTextColor}; --bs-btn-active-bg: var(--bs-primary); --bs-btn-active-border-color: var(--bs-primary); --bs-btn-focus-shadow-rgb: var(--bs-primary-rgb); --bs-btn-disabled-color: {$softBtnText}; --bs-btn-disabled-bg: rgba(var(--bs-primary-rgb), 0.15); --bs-btn-disabled-border-color: rgba(var(--bs-primary-rgb), 0.25); }
#{$wrapperId} .btn-outline-danger { --bs-btn-bg: rgba(var(--bs-danger-rgb), 0.12); --bs-btn-color: {$softBtnText}; --bs-btn-border-color: rgba(var(--bs-danger-rgb), 0.25); --bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--bs-danger); --bs-btn-hover-border-color: var(--bs-danger); --bs-btn-active-color: #fff; --bs-btn-active-bg: var(--bs-danger); --bs-btn-active-border-color: var(--bs-danger); --bs-btn-focus-shadow-rgb: var(--bs-danger-rgb); --bs-btn-disabled-color: {$softBtnText}; --bs-btn-disabled-bg: rgba(var(--bs-danger-rgb), 0.12); --bs-btn-disabled-border-color: rgba(var(--bs-danger-rgb), 0.25); }
#{$wrapperId} h1, #{$wrapperId} .h1 { font-size: 2.5em; } #{$wrapperId} h2, #{$wrapperId} .h2 { font-size: 2em; } #{$wrapperId} h3, #{$wrapperId} .h3 { font-size: 1.75em; } #{$wrapperId} h4, #{$wrapperId} .h4 { font-size: 1.5em; } #{$wrapperId} h5, #{$wrapperId} .h5 { font-size: 1.25em; } #{$wrapperId} h6, #{$wrapperId} .h6 { font-size: 1em; }
#{$wrapperId} .form-label { margin-bottom: 0; } #{$wrapperId} .card-header { font-size: 1em; } #{$wrapperId} .form-text, #{$wrapperId} .small { font-size: 0.85em; } #{$wrapperId} .extra-small { font-size: 0.75em; }
#{$wrapperId} .input-group .btn { border-color: var(--bs-border-color); z-index: 0; } #{$wrapperId} .input-group .btn:hover:not(:disabled) { background-color: rgba(0, 0, 0, 0.04); }
#{$wrapperId} .awf-main-card { width: 100%; max-width: var(--awf-max-width); min-width: 200px; margin: 0 auto; background-color: var(--bs-body-bg); border: var(--awf-border-width) solid var(--bs-border-color); border-radius: var(--awf-card-radius); box-shadow: var(--awf-box-shadow); position: relative; overflow: hidden; }
#{$wrapperId} .awf-preview-ribbon { position: absolute; top: 5px; right: -95px; transform: rotate(45deg); background-color: #dc3545; color: #ffffff; padding: 5px 40px; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; box-shadow: 0 10px 5px rgba(0,0,0,0.3); z-index: 1050; pointer-events: none; user-select: none; }
#{$wrapperId} .awf-grid-sections { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(max(var(--awf-sec-min-px), calc((100% - (1.5rem * (var(--awf-sec-cols) - 1))) / var(--awf-sec-cols))), 1fr)); }
#{$wrapperId} .awf-grid-fields { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(max(var(--awf-field-min-px), calc((100% - (1rem * (var(--awf-field-cols) - 1))) / var(--awf-field-cols))), 1fr)); }
#{$wrapperId} .awf-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.6); backdrop-filter: blur(5px); z-index: 1000; display: flex; align-items: center; justify-content: center; text-align: center; border-radius: var(--bs-border-radius); }
#{$wrapperId} .awf-overlay-content { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: 1px solid var(--bs-border-color); max-width: 80%; }
#{$wrapperId} .awf-relative-wrapper { min-height: 300px;}
#{$wrapperId} .awf-field { margin-bottom: var(--awf-field-spacing); }
#{$wrapperId} .awf-field-break-row { grid-column-start: 1; }
#{$wrapperId} .awf-field-full-width { grid-column: 1 / -1; }
#{$wrapperId} .awf-help-text { font-size: 0.85em; color: #6c757d; font-style: italic; margin-top: 0.25rem; }
#{$wrapperId} .awf-help-text:empty { display: none; }
#{$wrapperId} .awf-section-card { background-color: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: calc(var(--awf-card-radius) - 2px); box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: var(--awf-section-height); }
#{$wrapperId} .awf-section-card .card-header { background-color: rgba(0, 0, 0, 0.03); color: var(--bs-body-color); font-weight: bold; border-bottom: 1px solid var(--bs-border-color); }
#{$wrapperId} .awf-section-card .card-header:first-child { border-radius: var(--awf-card-radius) var(--awf-card-radius) 0 0; }
#{$wrapperId} .awf-section-panel { border: none; background: transparent; box-shadow: none; height: var(--awf-section-height); }
#{$wrapperId} .awf-section-title-panel { font-size: 1.25em; margin-bottom: 0; padding-bottom: 0.5rem; border-bottom: 1px solid var(--bs-border-color); }
#{$wrapperId} .awf-section-title-card { font-weight: 700; margin: 0; }
#{$wrapperId} .awf-section-subtitle { font-size: 0.9em; margin-top: -0.15rem; margin-left: 0.25rem; white-space: pre-line; }
#{$wrapperId} .awf-footer { margin-top: 3rem; padding-top: 1rem; border-top: 1px solid var(--bs-border-color); font-size: 0.875em; color: #6c757d; text-align: center; }
#{$wrapperId} .awf-required { color: #dc3545; font-weight: bold; }
#{$wrapperId} label, #{$wrapperId} .form-label, #{$wrapperId} .form-check-label { font-weight: var(--awf-label-weight); }
#{$wrapperId} .form-control:focus, #{$wrapperId} .form-select:focus { border-color: var(--bs-primary); {$inputFocusCssProps} }
#{$wrapperId} .awf-submit-btn { width: var(--awf-submit-width); }
#{$wrapperId} .awf-submit-container { width: 100%; text-align: " . ($submitWidthVal === '100%' ? 'center' : 'right') . "; }
#{$wrapperId} .was-validated .form-control:valid, #{$wrapperId} .was-validated .form-select:valid, #{$wrapperId} .was-validated .form-check-input:valid { border-color: var(--bs-border-color); background-image: none; box-shadow: none; }
#{$wrapperId} .was-validated .form-control:invalid, #{$wrapperId} .was-validated .form-select:invalid { background-image: none !important; border-color: #dc3545; }
#{$wrapperId} .awf-group-container { margin-bottom: 1.5rem; }
#{$wrapperId} .awf-group-title { font-size: 1.25em; margin-bottom: 1rem; font-weight: 600; }
#{$wrapperId} .awf-add-instance-btn { margin-top: 0.5rem; }
#{$wrapperId} .awf-group-container { grid-column: 1 / -1; width: 100%; margin-bottom: 1.5rem; }
#{$wrapperId} .awf-block-panel { background-color: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: var(--bs-border-radius); padding: 1rem; margin-bottom: 1rem; }
#{$wrapperId} .awf-block-title { font-size: 1em; font-weight: 600; margin-bottom: 0.75rem; padding-bottom: 0.25rem; border-bottom: 1px solid var(--bs-border-color); }
#{$wrapperId} .awf-tabs-container .nav-tabs { flex-wrap: nowrap !important; overflow-x: auto !important; overflow-y: hidden !important; white-space: nowrap !important; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch; }
#{$wrapperId} .awf-tabs-container .nav-tabs::-webkit-scrollbar { display: none; }
#{$wrapperId} .awf-tabs-container .nav-tabs .nav-item, #{$wrapperId} .awf-tabs-container .nav-tabs .nav-link { flex: 0 0 auto !important; }
#{$wrapperId} .nav-tabs { flex-wrap: nowrap !important; overflow-x: auto !important; overflow-y: hidden !important; white-space: nowrap !important; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch; }
#{$wrapperId} .nav-tabs::-webkit-scrollbar { display: none; }
#{$wrapperId} .nav-tabs .nav-item, #{$wrapperId} .nav-tabs .nav-link { flex: 0 0 auto !important; }
#{$wrapperId} .nav-tabs { border-bottom: 0; gap: 0; }
#{$wrapperId} .nav-tabs .nav-link { color: {$tabIdleText}; background-color: transparent; border: 1px solid {$tabIdleBorder}; border-top: 3px solid {$tabIdleBorder}; border-bottom-color: {$tabIdleBorder}; border-top-left-radius: var(--bs-border-radius); border-top-right-radius: var(--bs-border-radius); margin-bottom: 0 !important; margin-right: -1px; transition: color .15s ease-in-out, border-color .15s ease-in-out, background-color .15s ease-in-out; }
#{$wrapperId} .nav-tabs .nav-link:last-child { margin-right: 0; }
#{$wrapperId} .nav-tabs .nav-link:hover, #{$wrapperId} .nav-tabs .nav-link:focus-visible { color: var(--bs-body-color); background-color: {$tabHoverBg}; border-color: {$tabHoverBorder}; border-top-color: {$tabHoverBorder}; border-bottom-color: {$tabHoverBorder}; }
#{$wrapperId} .nav-tabs .nav-link.active, #{$wrapperId} .nav-tabs .nav-link:active { color: var(--bs-body-color); background-color: var(--bs-body-bg); border-color: {$tabIdleBorder}; border-top: 3px solid var(--bs-primary); border-bottom-color: transparent; font-weight: 600; box-shadow: none; position: relative; z-index: 2; margin-bottom: -1px !important; }
#{$wrapperId} .tab-pane { margin-top: -1px; }
#{$wrapperId} .awf-accordion { border: 1px solid {$tabIdleBorder}; border-radius: var(--bs-border-radius); overflow: hidden; }
#{$wrapperId} .awf-accordion-item + .awf-accordion-item { border-top: 1px solid {$tabIdleBorder}; }
#{$wrapperId} .awf-accordion-header { width: 100%; display: flex; justify-content: space-between; align-items: center; gap: .5rem; padding: .75rem 1rem; background-color: {$accIdleBg}; border: 0; border-left: 3px solid transparent; text-align: left; font-weight: 600; color: {$tabIdleText}; cursor: pointer; transition: color .15s ease-in-out, border-color .15s ease-in-out, background-color .15s ease-in-out; }
#{$wrapperId} .awf-accordion-header:hover, #{$wrapperId} .awf-accordion-header:focus-visible { color: var(--bs-body-color); background-color: {$accHoverBg}; }
#{$wrapperId} .awf-accordion-header.is-open { color: var(--bs-body-color); border-left-color: var(--bs-primary); background-color: rgba(var(--bs-primary-rgb), 0.2); }
#{$wrapperId} .awf-accordion-title { flex: 1 1 auto; }
#{$wrapperId} .awf-accordion-chevron { flex: 0 0 auto; width: .55em; height: .55em; margin-right: .25rem; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg); transition: transform .2s ease; }
#{$wrapperId} .awf-accordion-chevron.open { transform: rotate(-135deg); }
#{$wrapperId} .awf-accordion-body { padding: 1rem; }
";
        if ($inputCssProps !== "")  $html .= "\n".$inputCssProps;
        if ($selectCssProps !== "")  $html .= "\n".$selectCssProps;
        if ($floatingLabelFix !== "") $html .= "\n".$floatingLabelFix;
        if ($customCss !== "")  $html .= "\n".$customCss;
        if ($iconCss !== "")  $html .= "\n".$iconCss;
        if ($chevronCss !== "")  $html .= "\n".$chevronCss;
        if ($browserIconFix !== "")  $html .= "\n".$browserIconFix;
        if ($fileValidationFix !== "") $html .= "\n".$fileValidationFix;
        $html .= $this->newLine()."</style>".$this->newLine();
    
        return $html;
    }

    /**
     * Generates the body of the form, including the header, footer, and the form fields organized in sections according to the layout configuration.
     * It also includes the Alpine.js logic for checking the form's active status, 
     * pre-filling fields from URL parameters, validating inputs, and displaying server error messages.
     * 
     * @param FormConfig $config The form configuration containing the layout and field definitions
     * @param string $wrapperId The ID of the wrapper div, used for scoping and referencing in Alpine.js
     * @param string $actionUrl The URL to which the form will submit, used for the status check endpoint
     * @param bool $isPreview Whether the form is being generated for preview (in the builder) or for actual use, to conditionally include preview-only elements and skip the status check in preview mode
     * @return string The generated HTML for the body of the form as a string
     */
    private function generateBody(FormConfig $config, string $wrapperId, string $actionUrl, bool $isPreview): string {
        $layout = $config->layout;
        
        $headerHtml = $this->decode($layout->header_html);
        $footerHtml = $this->decode($layout->footer_html);

        $checkUrl = str_replace('entryPoint=stic_AWF_responseHandler', 'entryPoint=stic_AWF_checkStatus', $actionUrl);
        $closedFormTitle = htmlspecialchars($layout->closed_form_title);
        $closedFormText = $layout->closed_form_text;

        $jsConfig = json_encode([
            'checkUrl' => $isPreview ? '' : $checkUrl,
            'closedFormText' => $closedFormText,
            'isPreview' => $isPreview,
            'requiredFieldMessage' => translate('LBL_REQUIRED_FIELD_MESSAGE', 'stic_AWF_Forms')
        ]);
        $safeConfig = htmlspecialchars($jsConfig, ENT_QUOTES, 'UTF-8');

        $html = "";
        // Begin awf-main-card (wrapper)
        $html .= "<div class='awf-main-card p-4 p-md-5 my-4' x-data=\"awfForm({$safeConfig})\">" .$this->newLine('+');
        {
            // Begin awf-relative-wrapper (overlay Wrapper)
            $html .= "<div class='awf-relative-wrapper'>" .$this->newLine('+');
            {
                if ($isPreview) {
                    $ribbonText = translate('LBL_PREVIEW_TEXT', 'stic_AWF_Forms');
                    $html .= "<div class='awf-preview-ribbon'>{$ribbonText}</div>" .$this->newLine();

                    // Floating ToolBar
                    $html .= "<div style='position: fixed; top: 20px; left: 50%; transform: translateX(-50%);".
                                         "background: #343a40; color: #fff; padding: 8px 16px; border-radius: 50px;".
                                         "box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 9999;".
                                         "display: flex; align-items: center; gap: 12px;". 
                                         "font-family: system-ui, sans-serif; font-size: 14px;'>" .$this->newLine('+');
                    {
                        $toolBarText = translate('LBL_PREVIEW_TEXT', 'stic_AWF_Forms');
                        $activeText = translate('LBL_PREVIEW_ACTIVE_TEXT', 'stic_AWF_Forms');
                        $inactiveText = translate('LBL_PREVIEW_INACTIVE_TEXT', 'stic_AWF_Forms');
                        $html .= "<span style='opacity: 0.8; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;'>{$toolBarText}</span>" .$this->newLine();
                        $html .= "<div style='width: 1px; height: 16px; background: rgba(255,255,255,0.2);'></div>" .$this->newLine();
                        $html .= "<div class='form-check form-switch mb-0' style='min-height: auto;'>" .$this->newLine('+');
                        {
                            $html .= "<input class='form-check-input' type='checkbox' role='switch' id='simActiveSwitch' x-model='isActive' style='cursor: pointer;'>" .$this->newLine();
                            $html .= "<label class='form-check-label text-white' for='simActiveSwitch' style='cursor: pointer;'>" .$this->newLine('+');
                            {
                                $html .= "<span x-text=\"isActive ? '🟢 {$activeText}' : '🔴 {$inactiveText}'\"></span>" .$this->newLine();
                            }
                            $html .= "</label>" .$this->newLine('-');
                        }
                        $html .= "</div>" .$this->newLine('-');
                    }
                    $html .= "</div>" .$this->newLine('-');
                }

                // Overlay (Only if !isActive) ---
                $html .= "<div class='awf-overlay' x-show='!isActive' style='display: none;' x-transition>" .$this->newLine('+');
                {
                    $html .= "<div class='awf-overlay-content'>" .$this->newLine('+');
                    {
                        $html .= "<h3 class='h4 text-danger awf-field'>{$closedFormTitle}</h3>" .$this->newLine();
                        $html .= "<p class='mb-0 lead'>{$closedFormText}</p>" .$this->newLine();
                    }
                    $html .= "</div>" .$this->newLine('-');
                }
                $html .= "</div>" .$this->newLine('-');

                // Header
                if (!empty($headerHtml)) {
                    $html .= "<div class='mb-4'>{$headerHtml}</div>" .$this->newLine();
                }

                if ($isPreview) {
                    // In preview: prevent the submit and show an alert. The
                    // message is JSON-encoded (with hex-escaped quotes) and then
                    // HTML-escaped, so it survives inside the double-quoted
                    // attribute even when it contains apostrophes/quotes — the
                    // Catalan "L'enviament…" used to break the onsubmit handler
                    // (unbalanced alert string) and the form submitted instead.
                    $previewAlert = htmlspecialchars(
                        json_encode(translate('LBL_PREVIEW_MODE_ALERT', 'stic_AWF_Forms'), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    $formAttributes = 'action="#" autocomplete="off" onsubmit="event.preventDefault(); alert(' . $previewAlert . '); return false;"';
                    $alpineSubmit = "";
                } else {
                    $formAttributes = "action='{$actionUrl}' method='POST' novalidate enctype='multipart/form-data'";
                    $alpineSubmit = "@submit.prevent='submitForm(\$el)'";
                }

                // Begin Form
                $html .= "<form x-ref='form' {$formAttributes} {$alpineSubmit} class='needs-validation'>" .$this->newLine('+');
                {
                    // Honeypot: Invisible anti-spam. V2: Dynamic and Semantic
                    $randomSuffix = substr(md5(uniqid((string)mt_rand(), true)), 0, 6);
                    $honeypotName = 'awf_website_url_' . $randomSuffix;
                    $html .= "<div class='awf-form-group' style='opacity: 0; position: absolute; left: -9999px; z-index: -1;' aria-hidden='true'>" .$this->newLine('+');
                    {
                        $html .= "<label for='{$honeypotName}'>Website</label>" .$this->newLine();
                        $html .= "<input type='text' name='{$honeypotName}' id='{$honeypotName}' tabindex='-1' autocomplete='{$honeypotName}'>" .$this->newLine();
                    }
                    $html .= "</div>" .$this->newLine('-');

                    // TimeTrap: Hidden field to track time spent on form. V2: Server-side + HMAC
                    global $sugar_config;
                    $secretKey = $sugar_config['unique_key'] ?? 'default_fallback_key';
                    // Convert to string to ensure the full precision of microtime is preserved for the HMAC signature
                    $serverTs = (string)microtime(true);
                    $signature = hash_hmac('sha256', $serverTs, $secretKey);
                    $html .= "<input type='hidden' name='awf_submission_ts' value='{$serverTs}'>" .$this->newLine();
                    $html .= "<input type='hidden' name='awf_submission_token' value='{$signature}'>" .$this->newLine();

                    // Capture the URL of the page where the form is embedded
                    $html .= "<input type='hidden' name='awf_form_url' x-init=\"\$el.value = (window.self !== window.top) ? document.referrer : window.location.href\">" . $this->newLine();

                    // Capture the TimeZone of the user's browser for correct conversion on the backend
                    $html .= "<input type='hidden' name='awf_timezone' x-init=\"\$el.value = Intl.DateTimeFormat().resolvedOptions().timeZone\">" . $this->newLine();
                    
                    // Sections Grid
                    $html .= "<div class='awf-grid-sections'>" .$this->newLine('+');
                    {
                        foreach ($layout->structure as $section) {
                            $html .= $this->renderSectionNode($section, $config, $layout->theme);
                        }
                    }
                    $html .= "</div>" .$this->newLine('-');

                    // Send Button
                    $html .= "<div class='mt-4 awf-submit-container'>" .$this->newLine('+');
                    {
                        $btnText = htmlspecialchars($layout->submit_button_text);
                        $html .= "<button type='submit' class='btn btn-primary px-4 py-2 awf-submit-btn' :disabled='submitting' :class=\"{'disabled': submitting}\">" .$this->newLine('+');
                        {
                            $html .= "<span x-show='submitting' class='spinner-border spinner-border-sm me-2' role='status' aria-hidden='true' style='display: none;'></span>" .$this->newLine();
                            $html .= "<span>{$btnText}</span>" .$this->newLine();
                        }
                        $html .= "</button>" .$this->newLine('-');
                    }
                    $html .= "</div>" .$this->newLine('-');
                }
                $html .= "</form>" .$this->newLine('-');

                // Footer
                if (!empty($footerHtml)) {
                    $html .= "<div class='mt-5 pt-3 border-top text-muted small text-center'>{$footerHtml}</div>" .$this->newLine();
                }
            }
            $html .= "</div>" .$this->newLine('-');
        }
        $html .= "</div>" .$this->newLine('-');

        return $html;
    }

    /**
     * Dispatches the rendering of a layout node according to its type (Composite pattern).
     * Sections are rendered recursively; elements are resolved to their data block.
     *
     * @param FormLayoutNode $node The layout node to render (section or element)
     * @param FormConfig $config The full form configuration
     * @param FormTheme $theme The form theme
     * @param ?string $instanceIndexVar Alpine index variable for instance-aware rendering, or null for scalar
     * @param ?FormLayoutSection $parentSection The section that contains the node (labels context for groups)
     * @return string The generated HTML
     */
    private function renderLayoutNode(FormLayoutNode $node, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar = null, ?FormLayoutSection $parentSection = null, ?string $currentGroupRootId = null, array $outerIndexVars = []): string {
        if ($node instanceof FormLayoutSection) {
            return $this->renderSectionNode($node, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }
        if ($node instanceof FormLayoutElement) {
            return $this->renderElementNode($node, $config, $theme, $instanceIndexVar, $parentSection, $currentGroupRootId, $outerIndexVars);
        }
        return '';
    }

    /**
     * Renders a layout section as a visual container (panel or card), with optional
     * collapsible logic, and renders its children recursively.
     *
     * @param FormLayoutSection $section The layout section to render
     * @param FormConfig $config The full form configuration
     * @param FormTheme $theme The form theme
     * @param ?string $instanceIndexVar Alpine index variable for instance-aware rendering, or null for scalar
     * @param ?string $currentGroupRootId ID of the group root whose loop we are already inside (null outside any loop)
     * @param array $outerIndexVars Alpine variables of the enclosing group loops, outer to inner
     * @return string The generated HTML
     */
    private function renderSectionNode(FormLayoutSection $section, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar = null, ?string $currentGroupRootId = null, array $outerIndexVars = [], bool $withChrome = true): string {
        $groupRootBlock = null;
        if ($section instanceof FormLayoutGroupSection) {
            /** @var FormLayoutGroupSection $section */
            if ($currentGroupRootId === null) {
                $groupRootBlock = self::resolveGroupRootBlock($config, $section->groupRootBlockId);
            } else {
                // Designated subgroups render once by explicit identity.
                $candidate = $config->data_blocks[$section->groupRootBlockId] ?? null;
                if ($candidate && $candidate->id !== $currentGroupRootId
                    && self::blockBelongsToGroupInstance($candidate, $config, $currentGroupRootId)) {
                    $groupRootBlock = $candidate;
                }
            }
            if (!$groupRootBlock) {
                return "<!-- Group section has an invalid or missing group root reference -->" . $this->newLine();
            }
        } else if ($currentGroupRootId !== null && empty($section->groupTemplate)) {
            // Legacy nested hosts may announce a subgroup; the loop's own template is structural.
            $currentRoot = $config->data_blocks[$currentGroupRootId] ?? null;
            if (!$currentRoot || $currentRoot->isRepeatable() || $currentRoot->isOptional()) {
                $groupRootBlock = $this->findGroupRootInSection($config, $section, $currentGroupRootId);
            }
        }

        if ($groupRootBlock) {
            $groupBlocks = array_merge([$groupRootBlock], $config->getGroupDescendants($groupRootBlock));
            // A server-data optional group has no visible field but still
            // renders (its activation switch): never drop it here.
            if (!self::groupHasRenderableContent($groupBlocks, $config)) return '';
        } elseif (!self::sectionHasRenderableContent($section, $config, $currentGroupRootId)) {
            return '';
        }

        if ($groupRootBlock) {
            // Simple mandatory groups have no loop in the backend contract. Render them once with scalar field names.
            if (!$groupRootBlock->isRepeatable() && !$groupRootBlock->isOptional()) {
                return $this->generateSimpleGroupHtml($groupRootBlock, $section, $config, $theme, $instanceIndexVar, $outerIndexVars);
            }
            // Groups always render with their own chrome (the loop provides it)
            return $this->generateGroupHtml($groupRootBlock, $theme, $config, $instanceIndexVar, $section, $outerIndexVars);
        }

        // The group's element TEMPLATE renders chrome-less from inside the
        // group's loop: its own card IS the per-instance chrome (the loop
        // builds it with the instance title, the remove button and the
        // template's collapsible behavior)
        if (!empty($section->groupTemplate)) {
            return $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }

        // Tab PANE sections ('tab_item', a direct child of a 'tabs' container) render
        // chrome-less from anywhere: the tab chrome belongs to the parent container
        if ($section->containerType === 'tab_item') {
            return $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }

        // Accordion ITEM sections ('accordion_item', a direct child of an
        // accordion container) render chrome-less: the item chrome (header +
        // chevron) belongs to the parent accordion
        if ($section->containerType === 'accordion_item') {
            return $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }

        // Tabs CONTAINERS (tabs_card/tabs_panel): their nested sections become tab panes
        if ($withChrome && in_array($section->containerType, ['card_tabs', 'panel_tabs'], true)) {
            return $this->renderContainerSections($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars, $section->containerType === 'card_tabs');
        }

        // Accordion CONTAINERS (accordion_card/accordion_panel): their nested sections become accordion items
        if ($withChrome && in_array($section->containerType, ['card_accordion', 'panel_accordion'], true)) {
            return $this->renderAccordionSections($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars, $section->containerType === 'card_accordion');
        }

        // Pane content: the section's children without its own card/header
        if (!$withChrome) {
            return $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }

        // An auto-generated block HOST (titled with the block text) whose block
        // has NOTHING to show in the form renders chrome-less: its card would be
        // an empty titled box (the block's fields render nothing). Nested
        // subgroup hosts keep rendering their own cards inside it; user-titled
        // sections keep their own chrome (sectionHostedBlockId returns null).
        $hostedBlockId = self::sectionHostedBlockId($section, $config);
        if ($hostedBlockId !== null && !self::blockHasRenderableFields($config->data_blocks[$hostedBlockId])) {
            return $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
        }

        $containerClass = ($section->containerType === 'card') ? 'awf-section-card' : 'awf-section-panel';
        $sectionPanelId = "awf_sect_" . preg_replace('/[^a-zA-Z0-9_-]/', '', $section->id ?? '') . '_' . substr(md5($section->id ?? uniqid()), 0, 8);

        // Collapsible logic
        $isCollapsible = !empty($section->isCollapsible);
        $startOpen = empty($section->isCollapsed) ? 'true' : 'false';
        $xDataAttr = $isCollapsible ? "x-data=\"{ open: {$startOpen} }\" @invalid.capture=\"open = true\"" : "";
        // The element template's card renders borderless: it is the structural
        // container of the instance content (the nested host cards carry
        // their own frames)
        $borderlessStyle = !empty($section->groupTemplate) ? 'border: none;' : '';
        $styleAttr = $isCollapsible ? "style='height: auto !important; {$borderlessStyle}'" : ($borderlessStyle !== '' ? "style='{$borderlessStyle}'" : "");

        $html = "<div class='card {$containerClass}' {$xDataAttr} {$styleAttr}>" .$this->newLine('+');
        {
            // Header
            if ($section->showTitle && (!empty($section->title) || !empty($section->subtitle)))  {
                $toggleBtn = "";
                $cursorStyle = "";

                if ($isCollapsible) {
                    $cursorStyle = "cursor: pointer;"; 
                    $toggleBtn = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' " .
                                          "@click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$sectionPanelId}'>" .$this->newLine('+');
                    {
                        $toggleBtn .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" .$this->newLine();
                    }
                    $toggleBtn .= "</button>" .$this->newLine('-');
                }

                if ($section->containerType === 'panel') {
                    $clickAction = $isCollapsible ? "@click='open = !open'" : "";

                    $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$clickAction} style='{$cursorStyle}'>" .$this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" .$this->newLine('+');
                        {
                            if (!empty($section->title)) {
                                $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>".htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8')."</h4>" .$this->newLine();
                            }
                            if (!empty($section->subtitle)) {
                                $parsedSubtitle = htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8');
                                $marginTop = !empty($section->title) ? "mt-1" : "";
                                $html .= "<div class='awf-section-subtitle text-muted {$marginTop}' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$parsedSubtitle}</div>" .$this->newLine();
                            }
                        }
                        $html .= "</div>" .$this->newLine('-');
                        $html .= $toggleBtn .$this->newLine();
                    }
                    $html .= "</div>" .$this->newLine('-');
                    $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" .$this->newLine();

                } else if ($section->containerType === 'card') {
                    $clickAction = $isCollapsible ? "@click='open = !open'" : "";

                    $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$clickAction} style='{$cursorStyle}'>" .$this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" .$this->newLine('+');
                        {
                            if (!empty($section->title)) {
                                $html .= "<span>".htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8')."</span>" .$this->newLine();
                            }
                            if (!empty($section->subtitle)) {
                                $parsedSubtitle = htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8');
                                $marginTop = !empty($section->title) ? "mt-1" : "";
                                $html .= "<span class='awf-section-subtitle text-muted d-block {$marginTop}' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>{$parsedSubtitle}</span>" .$this->newLine();
                            }
                        }
                        $html .= "</div>" .$this->newLine('-');
                        $html .= $toggleBtn .$this->newLine();
                    }
                    $html .= "</div>" .$this->newLine('-');
                }
            }
            
            $showAttr = $isCollapsible ? "id='{$sectionPanelId}' x-show='open' x-transition" : "";
            $html .= "<div class='card-body' {$showAttr}>" .$this->newLine('+');
            {
                $html .= $this->renderSectionChildren($section, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars);
            }
            $html .= "</div>" .$this->newLine('-');
        }
        $html .= "</div>" .$this->newLine('-');

        return $html;
    }

    /**
     * Renders a section whose containerType is 'tabs_card' or 'tabs_panel':
     * its RENDERABLE nested sections become tab panes. Alpine drives the
     * switching (no Bootstrap JS needed). $bordered (tabs_card) wraps the tab
     * area in a card (border); tabs_panel keeps it plain. A tabs container
     * holds ONLY sections: any direct block/field element is grouped into a
     * synthetic trailing pane. Tab labels use the nested
     * section's title (or the translated fallback); hidden tab panes activate
     * automatically when a field inside them fails validation (@invalid.capture).
     */
    private function renderContainerSections(FormLayoutSection $section, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar, ?string $currentGroupRootId, array $outerIndexVars, bool $bordered): string {
        $sectionTitle = htmlspecialchars($section->title ?? '', ENT_QUOTES, 'UTF-8');
        $sectionSubtitle = htmlspecialchars($section->subtitle ?? '', ENT_QUOTES, 'UTF-8');

        // Collect renderable nested sections (panes) + direct elements
        $panes = [];
        $directElements = [];
        foreach ($section->elements as $el) {
            if ($el instanceof FormLayoutSection) {
                if ($el instanceof FormLayoutGroupSection || self::sectionHasRenderableContent($el, $config, $currentGroupRootId)) {
                    $panes[] = $el;
                }
            } else {
                $directElements[] = $el;
            }
        }
        // A tabs container holds only sections: group direct elements into a synthetic trailing pane, matching the wizard behavior
        if (!empty($directElements)) {
            $syntheticPane = new FormLayoutSection();
            $syntheticPane->id = 'synthetic_' . uniqid();
            $syntheticPane->title = translate('LBL_SECTION_NO_TITLE', 'stic_AWF_Forms');
            $syntheticPane->containerType = 'tab_item';
            $syntheticPane->showTitle = true;
            $syntheticPane->elements = $directElements;
            $panes[] = $syntheticPane;
        }
        if (empty($panes)) return '';
        $firstPaneId = $panes[0]->id;

        // The tab bar + panes area (shared by both flavors)
        $tabsHtml = "<div class='awf-tabs-container' style='grid-column: 1 / -1;' x-data=\"{ activeTab: '{$firstPaneId}' }\" @invalid.capture=\"const paneEl = \$event.target.closest('[data-awf-pane]'); if (paneEl) activeTab = paneEl.dataset.awfPane\" @awf-show-pane=\"activeTab = \$event.detail\">" . $this->newLine('+');
        {
            $tabsHtml .= "<div class='nav nav-tabs'>" . $this->newLine('+');
            foreach ($panes as $pane) {
                $paneLabel = htmlspecialchars($pane->title !== '' ? $pane->title : translate('LBL_SECTION_NO_TITLE', 'stic_AWF_Forms'), ENT_QUOTES, 'UTF-8');
                $tabsHtml .= "<button type='button' class='nav-link' :class=\"activeTab === '{$pane->id}' ? 'active' : ''\" @click=\"activeTab = '{$pane->id}'; \$el.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })\">" . $paneLabel . "</button>" . $this->newLine();
            }
            $tabsHtml .= "</div>" . $this->newLine('-');
            $tabsHtml .= "<div class='tab-content'>" . $this->newLine('+');
            foreach ($panes as $pane) {
                $isActive = $pane->id === $firstPaneId;
                // Visibility via a reactive :style binding (NOT x-show: Alpine
                // caches the element's initial inline display and would restore
                // 'none' for panes that start hidden — they would never show).
                // The static style='display: none' only prevents the FOUC before
                // Alpine initializes.
                $tabsHtml .= "<div class='tab-pane' data-awf-pane='{$pane->id}' style='display: none;' :style=\"'display: ' + (activeTab === '{$pane->id}' ? 'block' : 'none')\">" . $this->newLine('+');
                {
                    // Use the same framed body for every tab.
                    // always boxed inside a bordered white card. The pane's
                    // SUBTITLE (when set) shows as the pane's header (gray).
                    // The card KEEPS its top border on purpose: the tab bar has
                    // no baseline of its own (the active tab hides its bottom
                    // edge), so with a single tab nothing else would delimit
                    // the top of the content and the pane would look unframed.
                    // rounded-top-0 keeps the top corners square so the pane
                    // meets the tab bar cleanly.
                    $tabsHtml .= "<div class='card awf-section-card rounded-top-0 p-3'>" . $this->newLine('+');
                    {
                        $paneSubtitle = htmlspecialchars($pane->subtitle ?? '', ENT_QUOTES, 'UTF-8');
                        if ($paneSubtitle !== '') $tabsHtml .= "<div class='awf-section-subtitle text-muted mb-2' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$paneSubtitle}</div>" . $this->newLine();
                        $tabsHtml .= $this->renderSectionNode($pane, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars, false);
                    }
                    $tabsHtml .= "</div>" . $this->newLine('-');
                }
                $tabsHtml .= "</div>" . $this->newLine('-');
            }
            $tabsHtml .= "</div>" . $this->newLine('-');
        }
        $tabsHtml .= "</div>" . $this->newLine('-');

        // The header (title/subtitle + collapsible chevron) is rendered ONLY when
        // the section shows its title, exactly like a plain panel/card. Without
        // a header there is nothing to click, so collapse is inert: the content
        // must stay reachable, never hidden behind a toggle nobody can fire.
        $hasHeader = $section->showTitle && ($section->title !== '' || $section->subtitle !== '');
        // Collapsible support (exactly like standard sections): the WHOLE header
        // is clickable (@click + cursor pointer, like the standard panels/cards)
        // and the chevron toggles with .stop to avoid double-firing
        $isCollapsible = $hasHeader && !empty($section->isCollapsible);
        $startOpen = empty($section->isCollapsed);
        $bodyId = "awf_sect_" . md5($section->title ?? uniqid());
        $headerClickAttr = $isCollapsible ? "@click='open = !open'" : "";
        $headerCursorStyle = $isCollapsible ? "cursor: pointer;" : "";
        $chevronHtml = "";
        if ($isCollapsible) {
            $chevronHtml = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$bodyId}'>" . $this->newLine('+');
            {
                $chevronHtml .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
            }
            $chevronHtml .= "</button>" . $this->newLine('-');
        }
        $xDataAttr = $isCollapsible ? "x-data=\"{ open: " . ($startOpen ? 'true' : 'false') . " }\" @invalid.capture=\"open = true\"" : "";
        $bodyShowAttr = $isCollapsible ? "id='{$bodyId}' x-show='open' x-transition" : "";

        if ($bordered) {
            // 'card_tabs': everything framed in one .card; the title/subtitle in
            // the .card-header; the tabs at the top of the .card-body
            $html = "<div class='card mt-2' {$xDataAttr} style='height: auto !important;'>" . $this->newLine('+');
            {
                if ($hasHeader) {
                    $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$headerClickAttr} style='{$headerCursorStyle}'>" . $this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                        {
                            if ($section->title !== '') $html .= "<span>{$sectionTitle}</span>" . $this->newLine();
                            if ($section->subtitle !== '') $html .= "<span class='awf-section-subtitle text-muted d-block mt-1' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>{$sectionSubtitle}</span>" . $this->newLine();
                        }
                        $html .= "</div>" . $this->newLine('-');
                        $html .= $chevronHtml;
                    }
                    $html .= "</div>" . $this->newLine('-');
                }
                $html .= "<div class='card-body' {$bodyShowAttr}>" . $this->newLine('+');
                {
                    $html .= $tabsHtml;
                }
                $html .= "</div>" . $this->newLine('-');
            }
            $html .= "</div>" . $this->newLine('-');
        } else {
            // 'tabs_panel': the SAME chrome as a flat panel (card wrapper + h4
            // header + <hr>), with the tabs as its body
            $html = "<div class='card awf-section-panel' {$xDataAttr} style='height: auto !important;'>" . $this->newLine('+');
            {
                if ($hasHeader) {
                    $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$headerClickAttr} style='{$headerCursorStyle}'>" . $this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                        {
                            if ($section->title !== '') $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>{$sectionTitle}</h4>" . $this->newLine();
                            if ($section->subtitle !== '') $html .= "<div class='awf-section-subtitle text-muted mt-1' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$sectionSubtitle}</div>" . $this->newLine();
                        }
                        $html .= "</div>" . $this->newLine('-');
                        $html .= $chevronHtml;
                    }
                    $html .= "</div>" . $this->newLine('-');
                    $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                }
                $html .= "<div class='card-body' {$bodyShowAttr}>" . $this->newLine('+');
                {
                     $html .= $tabsHtml;
                }
                $html .= "</div>" . $this->newLine('-');
            }
            $html .= "</div>" . $this->newLine('-');
        }
        return $html;
    }

    /**
     * Renders a section whose containerType is 'card_accordion' or
     * 'panel_accordion': its RENDERABLE nested sections become accordion items,
     * and only ONE item is open at a time. Alpine drives the switching (no
     * Bootstrap JS needed). $bordered (card_accordion) wraps the accordion in a
     * card (border); panel_accordion keeps it as a flat panel. An accordion
     * container holds ONLY sections: any direct block/field element is grouped
     * into a synthetic trailing item. Hidden items activate
     * automatically when a field inside them fails validation (@invalid.capture).
     * The OPEN item is marked with the theme PRIMARY color (palette).
     */
    private function renderAccordionSections(FormLayoutSection $section, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar, ?string $currentGroupRootId, array $outerIndexVars, bool $bordered): string {
        $sectionTitle = htmlspecialchars($section->title ?? '', ENT_QUOTES, 'UTF-8');
        $sectionSubtitle = htmlspecialchars($section->subtitle ?? '', ENT_QUOTES, 'UTF-8');

        // Collect renderable nested sections (items) + direct elements
        $items = [];
        $directElements = [];
        foreach ($section->elements as $el) {
            if ($el instanceof FormLayoutSection) {
                if ($el instanceof FormLayoutGroupSection || self::sectionHasRenderableContent($el, $config, $currentGroupRootId)) {
                    $items[] = $el;
                }
            } else {
                $directElements[] = $el;
            }
        }
        // An accordion container holds only sections: group direct elements into a synthetic trailing item, matching the wizard behavior
        if (!empty($directElements)) {
            $syntheticItem = new FormLayoutSection();
            $syntheticItem->id = 'synthetic_' . uniqid();
            $syntheticItem->title = translate('LBL_SECTION_NO_TITLE', 'stic_AWF_Forms');
            $syntheticItem->containerType = 'accordion_item';
            $syntheticItem->showTitle = true;
            $syntheticItem->elements = $directElements;
            $items[] = $syntheticItem;
        }
        if (empty($items)) return '';
        $firstItemId = $items[0]->id;

        // Only ONE item open at a time: Alpine owns `openItem`. The @invalid.capture
        // handler opens the item that contains a field failing validation.
        $accHtml = "<div class='awf-accordion' style='grid-column: 1 / -1;' x-data=\"{ openItem: '{$firstItemId}' }\" @invalid.capture=\"const itemEl = \$event.target.closest('[data-awf-item]'); if (itemEl) openItem = itemEl.dataset.awfItem\" @awf-show-item=\"openItem = \$event.detail\">" . $this->newLine('+');
        {
            foreach ($items as $item) {
                $itemLabel = htmlspecialchars($item->title !== '' ? $item->title : translate('LBL_SECTION_NO_TITLE', 'stic_AWF_Forms'), ENT_QUOTES, 'UTF-8');
                $itemSubtitle = htmlspecialchars($item->subtitle ?? '', ENT_QUOTES, 'UTF-8');
                $accHtml .= "<div class='awf-accordion-item' data-awf-item='{$item->id}'>" . $this->newLine('+');
                {
                    $accHtml .= "<button type='button' class='awf-accordion-header' :class=\"openItem === '{$item->id}' ? 'is-open' : ''\" @click=\"openItem = (openItem === '{$item->id}' ? null : '{$item->id}')\" :aria-expanded=\"(openItem === '{$item->id}').toString()\">" . $this->newLine('+');
                    {
                        $accHtml .= "<span class='awf-accordion-title'>{$itemLabel}</span>" . $this->newLine();
                        $accHtml .= "<span class='awf-accordion-chevron' :class=\"openItem === '{$item->id}' ? 'open' : ''\"></span>" . $this->newLine();
                    }
                    $accHtml .= "</button>" . $this->newLine('-');
                    $accHtml .= "<div class='awf-accordion-body' x-show=\"openItem === '{$item->id}'\" x-transition>" . $this->newLine('+');
                    {
                        if ($itemSubtitle !== '') $accHtml .= "<div class='awf-section-subtitle text-muted mb-2' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$itemSubtitle}</div>" . $this->newLine();
                        $accHtml .= $this->renderSectionNode($item, $config, $theme, $instanceIndexVar, $currentGroupRootId, $outerIndexVars, false);
                    }
                    $accHtml .= "</div>" . $this->newLine('-');
                }
                $accHtml .= "</div>" . $this->newLine('-');
            }
        }
        $accHtml .= "</div>" . $this->newLine('-');

        // The header (title/subtitle + collapsible chevron) is rendered ONLY when
        // the section shows its title, exactly like a plain panel/card. Without
        // a header there is nothing to click, so collapse is inert: the content
        // must stay reachable, never hidden behind a toggle nobody can fire.
        $hasHeader = $section->showTitle && ($section->title !== '' || $section->subtitle !== '');
        $isCollapsible = $hasHeader && !empty($section->isCollapsible);
        $startOpen = empty($section->isCollapsed);
        $bodyId = "awf_sect_" . md5($section->title ?? uniqid());
        $headerClickAttr = $isCollapsible ? "@click='open = !open'" : "";
        $headerCursorStyle = $isCollapsible ? "cursor: pointer;" : "";
        $chevronHtml = "";
        if ($isCollapsible) {
            $chevronHtml = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$bodyId}'>" . $this->newLine('+');
            {
                $chevronHtml .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
            }
            $chevronHtml .= "</button>" . $this->newLine('-');
        }
        $xDataAttr = $isCollapsible ? "x-data=\"{ open: " . ($startOpen ? 'true' : 'false') . " }\" @invalid.capture=\"open = true\"" : "";
        $bodyShowAttr = $isCollapsible ? "id='{$bodyId}' x-show='open' x-transition" : "";

        if ($bordered) {
            // 'card_accordion': everything framed in one .card
            $html = "<div class='card mt-2' {$xDataAttr} style='height: auto !important;'>" . $this->newLine('+');
            {
                if ($hasHeader) {
                    $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$headerClickAttr} style='{$headerCursorStyle}'>" . $this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                        {
                            if ($section->title !== '') $html .= "<span>{$sectionTitle}</span>" . $this->newLine();
                            if ($section->subtitle !== '') $html .= "<span class='awf-section-subtitle text-muted d-block mt-1' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>{$sectionSubtitle}</span>" . $this->newLine();
                        }
                        $html .= "</div>" . $this->newLine('-');
                        $html .= $chevronHtml;
                    }
                    $html .= "</div>" . $this->newLine('-');
                }
                $html .= "<div class='card-body' {$bodyShowAttr}>" . $this->newLine('+');
                {
                    $html .= $accHtml;
                }
                $html .= "</div>" . $this->newLine('-');
            }
            $html .= "</div>" . $this->newLine('-');
        } else {
            // 'panel_accordion': the SAME chrome as a flat panel
            $html = "<div class='card awf-section-panel' {$xDataAttr} style='height: auto !important;'>" . $this->newLine('+');
            {
                if ($hasHeader) {
                    $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$headerClickAttr} style='{$headerCursorStyle}'>" . $this->newLine('+');
                    {
                        $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                        {
                            if ($section->title !== '') $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>{$sectionTitle}</h4>" . $this->newLine();
                            if ($section->subtitle !== '') $html .= "<div class='awf-section-subtitle text-muted mt-1' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$sectionSubtitle}</div>" . $this->newLine();
                        }
                        $html .= "</div>" . $this->newLine('-');
                        $html .= $chevronHtml;
                    }
                    $html .= "</div>" . $this->newLine('-');
                    $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                }
                $html .= "<div class='card-body' {$bodyShowAttr}>" . $this->newLine('+');
                {
                    $html .= $accHtml;
                }
                $html .= "</div>" . $this->newLine('-');
            }
            $html .= "</div>" . $this->newLine('-');
        }
        return $html;
    }

    /**
     * Renders a section's children with layout coherence between nested
     * sections: DIRECT section children are laid out in a nested
     * `.awf-grid-sections` grid (the SAME column distribution as the outer
     * sections), while block/field elements use the `.awf-grid-fields` grid.
     * Children are emitted in their original order, switching containers when
     * the element kind changes.
     */
    private function renderSectionChildren(FormLayoutSection $section, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar, ?string $currentGroupRootId, array $outerIndexVars): string {
        $html = '';
        $openContainer = '';
        $buffer = '';

        $flush = function () use (&$html, &$buffer, &$openContainer) {
            if ($openContainer === '') return;
            // Do NOT emit an empty grid wrapper: callers (e.g. the group
            // instance content) rely on an EMPTY string to fall back to their
            // flat rendering. An empty `<div class='awf-grid-sections'></div>`
            // would look "non-empty" and silently skip that fallback.
            if (trim($buffer) !== '') {
                $html .= "<div class='{$openContainer}'>" . $this->newLine('+');
                {
                    $html .= $buffer;
                }
                $html .= "</div>" . $this->newLine('-');
            }
            $buffer = '';
            $openContainer = '';
        };

        foreach ($section->elements as $childNode) {
            if ($childNode instanceof FormLayoutSection) {
                if ($openContainer !== 'awf-grid-sections') {
                    $flush();
                    $openContainer = 'awf-grid-sections';
                }
                $buffer .= $this->renderLayoutNode($childNode, $config, $theme, $instanceIndexVar, $section, $currentGroupRootId, $outerIndexVars);
            } else {
                if ($openContainer !== 'awf-grid-fields') {
                    $flush();
                    $openContainer = 'awf-grid-fields';
                }
                $buffer .= $this->renderLayoutNode($childNode, $config, $theme, $instanceIndexVar, $section, $currentGroupRootId, $outerIndexVars);
            }
        }
        $flush();
        return $html;
    }

    /**
     * Renders a layout element resolving its data block. Child blocks of a group
     * are not rendered standalone: they are rendered inside their root's group loop.
     *
     * @param FormLayoutElement $element The layout element to render
     * @param FormConfig $config The full form configuration
     * @param FormTheme $theme The form theme
     * @param ?string $instanceIndexVar Alpine index variable for instance-aware rendering, or null for scalar
     * @param ?FormLayoutSection $parentSection The section that contains the element (labels context for groups)
     * @param array $outerIndexVars Alpine variables of the enclosing group loops, outer to inner
     * @return string The generated HTML
     */
    private function renderElementNode(FormLayoutElement $element, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar = null, ?FormLayoutSection $parentSection = null, ?string $currentGroupRootId = null, array $outerIndexVars = []): string {
        $block = $config->data_blocks[$element->ref_id] ?? null;
        if (!$block) {
            return "<!-- DataBlock '{$element->ref_id}' not found -->" . $this->newLine();
        }

        // Unbundled field element: renders a single field. Inside a group loop it
        // renders instance-aware (with the loop's index variable); outside a loop
        // it renders scalar.
        if ($element->type === 'field') {
            if (!isset($block->fields[$element->field_name])) {
                return "<!-- Field '{$element->field_name}' not found in block '{$block->name}' -->" . $this->newLine();
            }
            $field = $block->fields[$element->field_name];
            if ($currentGroupRootId !== null && !self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId)) {
                return "<!-- Field element is outside the current group instance -->" . $this->newLine();
            }

            if ($field->type_field === DataBlockFieldType::FIXED) {
                return "<!-- Field '{$element->field_name}' is a fixed field and is not rendered -->" . $this->newLine();
            }

            return $this->renderField($field, $theme, $currentGroupRootId !== null ? $instanceIndexVar : null, $outerIndexVars);
        }

        $currentRoot = $currentGroupRootId !== null ? ($config->data_blocks[$currentGroupRootId] ?? null) : null;
        $isSimpleGroupContext = $currentRoot !== null
            && !$currentRoot->isRepeatable()
            && !$currentRoot->isOptional();
        if ($isSimpleGroupContext) {
            if ($block->isRepeatable() || $block->isOptional()) {
                return $this->generateGroupHtml($block, $theme, $config, $instanceIndexVar, $parentSection, $outerIndexVars);
            }
            if ($parentSection !== null && self::sectionIsDedicatedBlockHost($parentSection, $block->id)) {
                $html = '';
                foreach ($block->fields as $field) {
                    if ($field->type_field === DataBlockFieldType::FIXED) continue;
                    $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
                }
                return $html;
            }
            return $this->renderBlockPanel($block, $theme, $instanceIndexVar, $outerIndexVars);
        }

        $isGroupHead = $block->isRepeatable() || $block->isOptional() || !empty($config->getGroupChildren($block));

        if ($isGroupHead) {
            if (!empty($block->group_root) && $currentGroupRootId === null) {
                return "<!-- Child group root '{$block->name}' is rendered inside its parent group's loop -->" . $this->newLine();
            }
            if ($currentGroupRootId === $block->id && $instanceIndexVar !== null) {
                // The head block element inside its own group loop: the head's
                // OWN fields are addressed by its own loop index (plus the
                // enclosing ones) — the head is one instance per loop iteration
                // (a looped subgroup head repeats per [i][j]).
                // Inside its DEDICATED host section the host's chrome (title +
                // frame) already represents the block: render the fields without
                // a nested panel (no duplicated title)
                if ($parentSection !== null && self::sectionIsDedicatedBlockHost($parentSection, $block->id)) {
                    return $this->renderBlockInstanceFields($block, $theme, $instanceIndexVar, $outerIndexVars);
                }
                return $this->renderBlockInstancePanel($block, $theme, $instanceIndexVar, $outerIndexVars);
            }
            if ($currentGroupRootId === null) {
                // The group section already renders the head block's fields inside its own loop, so the head block element is redundant and skipped.
                $alreadyInGroup = $parentSection instanceof FormLayoutGroupSection && $parentSection->groupRootBlockId === $block->id;
                $siblingGroup = $parentSection !== null && self::sectionHasGroupForBlock($parentSection, $block->id);
                if ($alreadyInGroup || $siblingGroup) {
                    return "<!-- Group head '{$block->name}' is already rendered by its group section -->" . $this->newLine();
                }
                $labelSection = $parentSection ? $this->topLevelAncestorSection($config, $parentSection) : $parentSection;
                return $this->generateDataBlockHtml($block, $theme, $config, $instanceIndexVar, $labelSection, $outerIndexVars);
            }
            if ($instanceIndexVar !== null && self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId)) {
                $groupSectionContext = $parentSection instanceof FormLayoutGroupSection ? null : $parentSection;
                return $this->generateGroupHtml($block, $theme, $config, $instanceIndexVar, $groupSectionContext, $outerIndexVars);
            }
            return "<!-- Group root '{$block->name}' is rendered by its group section loop -->" . $this->newLine();
        }

        if (!empty($block->group_root)) {
            if ($currentGroupRootId !== null && self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId) && $instanceIndexVar !== null) {
                // Inside its dedicated host section: fields only (no duplicated title)
                if ($parentSection !== null && self::sectionIsDedicatedBlockHost($parentSection, $block->id)) {
                    return $this->renderBlockInstanceFields($block, $theme, $instanceIndexVar, $outerIndexVars);
                }
                return $this->renderBlockInstancePanel($block, $theme, $instanceIndexVar, $outerIndexVars);
            }
            return "<!-- Child block '{$block->name}' is rendered inside its group root's loop -->" . $this->newLine();
        }

        // Standalone scalar block
        return $this->generateDataBlockHtml($block, $theme, $config, $instanceIndexVar, $parentSection, $outerIndexVars);
    }

    /**
     * Returns the top-level section of the layout that contains (directly or
     * through nested sections) the given section. Falls back to the section
     * itself when it is already top-level or cannot be found.
     */
    private function topLevelAncestorSection(FormConfig $config, FormLayoutSection $section): FormLayoutSection {
        foreach ($config->layout->structure as $topSection) {
            if ($topSection === $section || $this->sectionContainsSection($topSection, $section)) {
                return $topSection;
            }
        }
        return $section;
    }

    private function sectionContainsSection(FormLayoutSection $outer, FormLayoutSection $inner): bool {
        foreach ($outer->elements as $el) {
            if ($el === $inner) return true;
            if ($el instanceof FormLayoutSection && $this->sectionContainsSection($el, $inner)) return true;
        }
        return false;
    }

    private static function sectionContainsElementForBlock(FormLayoutSection $section, string $blockId): bool {
        foreach ($section->elements as $element) {
            if ($element instanceof FormLayoutElement && $element->ref_id === $blockId) return true;
            if ($element instanceof FormLayoutSection && self::sectionContainsElementForBlock($element, $blockId)) return true;
        }
        return false;
    }

    /** Whether a direct child section already renders `blockId` as its group root. */
    private static function sectionHasGroupForBlock(FormLayoutSection $section, string $blockId): bool {
        foreach ($section->elements as $element) {
            if ($element instanceof FormLayoutGroupSection && $element->groupRootBlockId === $blockId) return true;
        }
        return false;
    }

    /**
     * Helper to check if a layout element produces renderable content.
     * Children of a group root are covered by their root's element and never
     * render standalone, so they do not count.
     */
    private static function elementHasRenderableContent(FormLayoutElement $element, FormConfig $config, ?string $currentGroupRootId = null): bool {
        if ($element->type === 'field') {
            // Unbundled field element: fixed fields are resolved server-side;
            // hidden fields still produce an input and must not be dropped.
            $block = $config->data_blocks[$element->ref_id] ?? null;
            if (!$block) return false;
            if ($currentGroupRootId !== null && !self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId)) return false;
            $field = $block->fields[$element->field_name] ?? null;
            if (!$field) return false;
            return $field->type_field !== DataBlockFieldType::FIXED;
        }
        if ($element->type !== 'datablock') return true;
        $block = $config->data_blocks[$element->ref_id] ?? null;

        if (!$block) return false;
        if ($currentGroupRootId !== null && !self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId)) return false;

        // Inside its group's loop, a member block renders as an instance panel;
        // outside that loop it is covered by its root's element
        if (!empty($block->group_root)) {
            return $currentGroupRootId !== null && self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId);
        }

        // Group head or standalone: check if root or any descendant has fields
        $blockChildren = $config->getGroupChildren($block);
        if (!empty($blockChildren)) {
            $descendants = $config->getGroupDescendants($block);
            $groupBlocks = array_merge([$block], $descendants);
            return self::groupHasRenderableContent($groupBlocks, $config);
        }

        return self::blockHasRenderableInputs($block);
    }

    private static function resolveGroupRootBlock(FormConfig $config, string $blockId): ?FormDataBlock {
        if ($blockId === '') return null;
        $block = $config->data_blocks[$blockId] ?? null;
        if (!$block || $block->group_root !== '') return null;
        $isGroupHead = $block->isRepeatable()
            || $block->isOptional()
            || !empty($config->getGroupChildren($block));
        return $isGroupHead ? $block : null;
    }

    private static function blockBelongsToGroupInstance(FormDataBlock $block, FormConfig $config, string $groupRootId): bool {
        if ($block->id === $groupRootId) return true;
        // Walk the full chain for unlimited optional nesting; stop on malformed cycles.
        $current = $block;
        $visited = [$current->id => true];
        while ($current->group_root !== '') {
            $parentId = $current->group_root;
            if ($parentId === $groupRootId) return true;
            if (isset($visited[$parentId])) break;
            $visited[$parentId] = true;
            $parent = $config->data_blocks[$parentId] ?? null;
            if (!$parent) break;
            $current = $parent;
        }
        return false;
    }

    /**
     * Helper to check if a section has any renderable element, recursively
     * (nested sections are traversed).
     */
    private static function sectionHasRenderableContent(FormLayoutSection $section, FormConfig $config, ?string $currentGroupRootId = null): bool {
        if ($section instanceof FormLayoutGroupSection && $currentGroupRootId === null) {
            $rootBlock = self::resolveGroupRootBlock($config, $section->groupRootBlockId);
            if (!$rootBlock) return false;
            $groupBlocks = array_merge([$rootBlock], $config->getGroupDescendants($rootBlock));
            return self::groupHasRenderableContent($groupBlocks, $config);
        }
        foreach ($section->elements as $childNode) {
            if ($childNode instanceof FormLayoutSection) {
                if (self::sectionHasRenderableContent($childNode, $config, $currentGroupRootId)) return true;
            } elseif ($childNode instanceof FormLayoutElement) {
                if (self::elementHasRenderableContent($childNode, $config, $currentGroupRootId)) return true;
            }
        }
        return false;
    }

    /**
     * Finds the group root block whose group is represented by the given section:
     * the first group head found (depth-first) that is not the group root of the
     * loop we are already rendering inside.
     */
    private function findGroupRootInSection(FormConfig $config, FormLayoutSection $section, ?string $currentGroupRootId = null): ?FormDataBlock {
        foreach ($section->elements as $el) {
            if ($el instanceof FormLayoutElement) {
                $block = $config->data_blocks[$el->ref_id] ?? null;
                if (!$block) continue;
                $isHead = $block->isRepeatable() || $block->isOptional() || !empty($config->getGroupChildren($block));
                if (!$isHead) continue;
                if ($block->id === $currentGroupRootId) continue;
                // An element can only announce its subgroup FROM INSIDE the
                // block's OWN designated group section. An element moved into a
                // FOREIGN host (manual edit, cross-host move or corruption)
                // would otherwise hijack that host as the subgroup's loop and
                // REPLACE the host block's own fields (content lost). Without
                // this guard, a fully-unbundled nested head would also lose
                // its instance loop.
                $ownDesignated = $this->findDesignatedGroupSectionFor($config->layout, $block->id);
                if ($ownDesignated !== null && !$this->sectionIsInsideSubtree($ownDesignated, $section)) continue;
                if ($currentGroupRootId === null || self::blockBelongsToGroupInstance($block, $config, $currentGroupRootId)) {
                    return $block;
                }
            } elseif ($el instanceof FormLayoutSection && $el->groupTemplate === true) {
                // Only the group's OWN template is structural depth for head
                // detection. Recursing into any nested section would let a
                // subgroup designated inside this host hijack it and REPLACE
                // the host block's fields (e.g. Persona disappearing).
                $found = $this->findGroupRootInSection($config, $el, $currentGroupRootId);
                if ($found) return $found;
            }
        }
        return null;
    }

    /**
     * Finds the designated group section of a block (the FormLayoutGroupSection
     * whose groupRootBlockId is the block's id), wherever it lives in the layout.
     */
    private function findDesignatedGroupSectionFor(FormLayout $layout, string $blockId): ?FormLayoutSection {
        foreach ($layout->structure ?? [] as $section) {
            $found = $this->findDesignatedGroupSectionInSection($section, $blockId);
            if ($found) return $found;
        }
        return null;
    }

    private function findDesignatedGroupSectionInSection(FormLayoutSection $section, string $blockId): ?FormLayoutSection {
        if ($section instanceof FormLayoutGroupSection && $section->groupRootBlockId === $blockId) return $section;
        foreach ($section->elements ?? [] as $el) {
            if ($el instanceof FormLayoutSection) {
                $found = $this->findDesignatedGroupSectionInSection($el, $blockId);
                if ($found) return $found;
            }
        }
        return null;
    }

    /**
     * Whether $section lives inside the subtree of $subtreeRoot (itself included).
     */
    private function sectionIsInsideSubtree(FormLayoutSection $subtreeRoot, FormLayoutSection $section): bool {
        if ($subtreeRoot === $section) return true;
        foreach ($subtreeRoot->elements ?? [] as $el) {
            if ($el instanceof FormLayoutSection) {
                if ($el === $section || $this->sectionIsInsideSubtree($el, $section)) return true;
            }
        }
        return false;
    }

    /**
     * Recursively walks a layout node collecting the referenced data blocks and
     * detecting collapsible sections (used by the CSS generator).
     */
    private function collectLayoutData(FormLayoutNode $node, FormConfig $config, array &$blocks, bool &$hasCollapsible): void {
        if ($node instanceof FormLayoutSection) {
            if (!empty($node->isCollapsible)) {
                $hasCollapsible = true;
            }
            foreach ($node->elements as $childNode) {
                $this->collectLayoutData($childNode, $config, $blocks, $hasCollapsible);
            }
        } elseif ($node instanceof FormLayoutElement) {
            // Both block elements and unbundled field elements reference a data
            // block (ref_id); collect it so the CSS includes the needed subtypes
            if (isset($config->data_blocks[$node->ref_id])) {
                $blocks[] = $config->data_blocks[$node->ref_id];
            }
        }
    }

    /**
     * Generates the HTML for a given data block, iterating through its fields and rendering each field according to its type and the form theme.
     * @param FormDataBlock $block The data block containing the fields to be rendered
     * @param FormTheme $theme The form theme containing styling information that may affect how fields are rendered (e.g., floating labels)
     * @param FormConfig $config The full form configuration
     * @param ?string $instanceIndexVar Alpine index variable for instance-aware rendering, or null for scalar
     * @param ?FormLayoutSection $section The layout section that contains the block (source of the group labels and title)
     * @param array $outerIndexVars Alpine variables of the enclosing group loops, outer to inner
     * @return string The generated HTML for the data block as a string
     */
    private function generateDataBlockHtml(FormDataBlock $block, FormTheme $theme, FormConfig $config, ?string $instanceIndexVar = null, ?FormLayoutSection $section = null, array $outerIndexVars = []): string {
        // Delegate group heads to the group renderer.
        // Repeatable and optional groups use the indexed Alpine x-for wrapper (instance-aware).
        // Simple groups (mandatory, max=1) with children render the root fields directly + children
        // inline with STATIC field names (no instance index).
        $children = $config->getGroupChildren($block);
        if ($block->isRepeatable() || $block->isOptional()) {
            return $this->generateGroupHtml($block, $theme, $config, $instanceIndexVar, $section, $outerIndexVars);
        }
        $html = "";
        // Root block fields (scalar rendering, or enclosing-loop aware when this
        // simple group is nested inside a repeatable/optional parent).
        foreach ($block->fields as $field) {
            if ($field->type_field === DataBlockFieldType::FIXED) continue;
            $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
        }
        // Simple group with children: render descendants inline. Looped children
        // keep their own instance loop; simple descendants remain scalar.
        foreach ($children as $childBlock) {
            // Skip blocks with no input to emit anywhere in their subtree.
            // Hidden fields count because they still carry submitted values.
            if (!self::groupSubtreeHasRenderableInputs($childBlock, $config)) continue;
            if ($childBlock->isRepeatable() || $childBlock->isOptional()) {
                $html .= $this->generateGroupHtml($childBlock, $theme, $config, $instanceIndexVar, $section, $outerIndexVars);
            } else {
                $html .= $this->generateDataBlockHtml($childBlock, $theme, $config, $instanceIndexVar, $section, $outerIndexVars);
            }
        }
        return $html;
    }

    /**
     * Render a mandatory simple group once, using the backend's scalar naming contract while preserving its layout chrome.
     */
    private function generateSimpleGroupHtml(FormDataBlock $rootBlock, FormLayoutSection $section, FormConfig $config, FormTheme $theme, ?string $instanceIndexVar, array $outerIndexVars): string {
        $templateSection = null;
        foreach ($section->elements as $element) {
            if ($element instanceof FormLayoutSection && (!empty($element->groupTemplate) || $element->containerType === 'tab_item')) {
                $templateSection = $element;
                break;
            }
        }
        $contentSection = $templateSection ?? $section;

        $staticSection = new FormLayoutSection();
        $staticSection->id = $section->id;
        $staticSection->type = 'section';
        $staticSection->title = $section->title;
        $staticSection->subtitle = $section->subtitle;
        $staticSection->containerType = $section->containerType;
        $staticSection->showTitle = $section->showTitle;
        $staticSection->is_custom_title = $section->is_custom_title;
        $staticSection->isCollapsible = $section->isCollapsible;
        $staticSection->isCollapsed = $section->isCollapsed;
        $staticSection->toggle_label = $section->toggle_label;
        $staticSection->add_button_label = $section->add_button_label;
        $staticSection->remove_button_label = $section->remove_button_label;
        $staticSection->elements = $contentSection->elements;

        // Legacy/manual layouts may omit whole block hosts. Add only missing
        // blocks so every descendant is emitted once with scalar names.
        $groupBlocks = array_merge([$rootBlock], $config->getGroupDescendants($rootBlock));
        foreach ($groupBlocks as $groupBlock) {
            if (self::sectionContainsElementForBlock($staticSection, $groupBlock->id)) continue;
            if (!self::groupSubtreeHasRenderableInputs($groupBlock, $config)
                && !self::isServerDataOptionalGroup($groupBlock, $config)) {
                continue;
            }
            $staticSection->elements[] = FormLayoutElement::fromJsonArray($staticSection, [
                'type' => 'datablock',
                'ref_id' => $groupBlock->id,
            ]);
        }

        return $this->renderSectionNode($staticSection, $config, $theme, $instanceIndexVar, $rootBlock->id, $outerIndexVars, true);
    }

    /**
     * Renders the OPTIONAL group activation switch (a checkbox that posts the
     * `_toggle_{BlockName}` signal the server reads to decide whether to persist
     * the block). Inside an enclosing group loop the signal name and the
     * DOM id/for are indexed by the enclosing loop variables, so each repetition
     * gets its own switch (a static id would make every label toggle the first
     * repetition's switch).
     *
     * @param FormDataBlock $rootBlock The optional group root block
     * @param string $toggleLabel The already-escaped switch label
     * @param array $contentOuterVars Alpine variables of the enclosing loops, outer to inner
     * @return string The switch HTML
     */
    private function renderOptionalToggleSwitch(FormDataBlock $rootBlock, string $toggleLabel, array $contentOuterVars): string {
        $toggleSignalName = '_toggle_' . $rootBlock->name;
        if (!empty($contentOuterVars)) {
            $indexedSignalName = $toggleSignalName;
            $switchIdExpr = "'switch_{$rootBlock->id}'";
            foreach ($contentOuterVars as $outerVar) {
                $indexedSignalName .= "[' + {$outerVar} + ']";
                $switchIdExpr .= " + '_' + {$outerVar}";
            }
            $switchNameAttr = ":name=\"'{$indexedSignalName}'\"";
            $switchIdAttr = ":id=\"{$switchIdExpr}\"";
            $switchForAttr = ":for=\"{$switchIdExpr}\"";
        } else {
            $switchNameAttr = "name='{$toggleSignalName}'";
            $switchIdAttr = "id='switch_{$rootBlock->id}'";
            $switchForAttr = "for='switch_{$rootBlock->id}'";
        }
        $html = "<div class='form-check form-switch mb-3 awf-optional-switch'>" . $this->newLine('+');
        {
            $html .= "<input class='form-check-input' type='checkbox' role='switch' {$switchIdAttr} {$switchNameAttr} value='1' x-model='active' " .
                    "@change=\"if (!active) { instances = []; } else if (instances.length === 0) { instances.push({ id: nextInstanceId++ }); }\">" . $this->newLine();
            $html .= "<label class='form-check-label mb-0' {$switchForAttr}>{$toggleLabel}</label>" . $this->newLine();
        }
        $html .= "</div>" . $this->newLine('-');
        return $html;
    }

    /**
     * Renders a server-data optional group as a single activation switch.
     * switch: no section title, no card frame and no body. When the user turns
     * it on, the server persists the block's server-resolved data (FIXED fields,
     * relations); when off, nothing is sent.
     *
     * @param FormDataBlock $rootBlock The optional group root block
     * @param ?FormLayoutSection $section The layout section (source of the label)
     * @param array $contentOuterVars Alpine variables of the enclosing loops, outer to inner
     * @return string The switch-only HTML
     */
    private function renderServerDataOptionalGroup(FormDataBlock $rootBlock, ?FormLayoutSection $section, array $contentOuterVars, FormConfig $config, FormTheme $theme): string {
        $sectionTitle = ($section && $section->title !== '') ? $section->title : ($rootBlock->group_title ?: $rootBlock->text);
        $toggleLabel = htmlspecialchars(($section && $section->toggle_label !== '') ? $section->toggle_label : (translate('LBL_DATABLOCK_INCLUDE_LABEL_DEFAULT', 'stic_AWF_Forms') . " " . $sectionTitle), ENT_QUOTES, 'UTF-8');
        // Stable JS hooks for AWF.setGroupOptional / isGroupOptional: server-data
        // groups are ALWAYS Wizard-optional (min_instances = 0 by definition)
        $safeBlockName = htmlspecialchars($rootBlock->name, ENT_QUOTES, 'UTF-8');
        $html = "<div class='awf-group-container mb-4' data-awf-group='{$safeBlockName}' data-awf-optional='1' x-data=\"{ active: false, nextInstanceId: 1, instances: [] }\">" . $this->newLine('+');
        {
            $html .= $this->renderOptionalToggleSwitch($rootBlock, $toggleLabel, $contentOuterVars);
            // Instance materialization: the server discovers group instances from
            // the submitted Block matrix (`resolveInstances`). A server-data group
            // submits no visible field, so without a hidden input the switch alone
            // would resolve ZERO instances and nothing would persist. Emit the
            // block's HIDDEN (non-fixed) fields (their values create the instance)
            // plus, for FIXED-only groups, a marker. FIXED fields need no input
            // (resolved from configuration). The single instance uses the static
            // index 0 at the group's own level (no x-for loop here).
            $groupBlocks = array_merge([$rootBlock], $config->getGroupDescendants($rootBlock));
            $hasHidden = false;
            foreach ($groupBlocks as $b) {
                foreach ($b->fields as $fieldDef) {
                    if ($fieldDef->type_field === DataBlockFieldType::FIXED) continue;
                    if ($fieldDef->type_in_form !== 'hidden') continue;
                    $hasHidden = true;
                    $html .= $this->renderServerDataHiddenField($b, $fieldDef, $contentOuterVars);
                }
            }
            if (!$hasHidden) {
                $html .= $this->renderServerDataMarker($rootBlock, $contentOuterVars);
            }
        }
        $html .= "</div>" . $this->newLine('-');
        return $html;
    }

    /**
     * Renders a HIDDEN (non-fixed) field of a server-data group as a hidden
     * input, indexed with the static single-instance index 0 at the group's own
     * level (plus the dynamic enclosing loop variables when nested). Its
     * submitted value materializes the instance server-side.
     */
    private function renderServerDataHiddenField(FormDataBlock $block, FormDataBlockField $field, array $contentOuterVars): string {
        $val = htmlspecialchars($field->value ?? '', ENT_QUOTES, 'UTF-8');
        $fieldName = $field->name;
        if (empty($contentOuterVars)) {
            $nameAttr = "name='{$block->name}[0][{$fieldName}]'";
            $idAttr = "id='f_{$block->name}_0_{$fieldName}'";
        } else {
            $idxExpr = "'{$block->name}[' + " . implode(" + '][' + ", $contentOuterVars) . " + '][0][{$fieldName}]'";
            $nameAttr = ":name=\"{$idxExpr}\"";
            $idExpr = "'f_{$block->name}_' + " . implode(" + '_' + ", $contentOuterVars) . " + '_0_{$fieldName}'";
            $idAttr = ":id=\"{$idExpr}\"";
        }
        // Disable while the group switch is off to avoid materializing the instance when the user does not want it.
        return "<input type='hidden' {$nameAttr} {$idAttr} value='{$val}' :disabled=\"!active\">" . $this->newLine();
    }

    /**
     * Renders the instance marker of a FIXED-only server-data group: a hidden
     * input that materializes the single instance (index 0) server-side. The
     * resolver ignores the unknown field; the FIXED data is resolved from
     * configuration and persisted when the switch is on.
     */
    private function renderServerDataMarker(FormDataBlock $rootBlock, array $contentOuterVars): string {
        if (empty($contentOuterVars)) {
            $nameAttr = "name='{$rootBlock->name}[0][_awf_server_data]'";
        } else {
            $idxExpr = "'{$rootBlock->name}[' + " . implode(" + '][' + ", $contentOuterVars) . " + '][0][_awf_server_data]'";
            $nameAttr = ":name=\"{$idxExpr}\"";
        }
        // Disable while the switch is off to avoid materializing the instance when the user does not want it
        return "<input type='hidden' {$nameAttr} value='1' :disabled=\"!active\">" . $this->newLine();
    }

    /**
     * Renders a group for a root data block. Handles three group types:
     * - Repeatable (max > 1): x-for loop with add/remove buttons
     * - Optional (min = 0, max = 1): master switch + single instance
     * - Simple with children (min = 1, max = 1): single instance, no switch
     *
     * Direct children are rendered recursively (subgroup heads) or as panels (simple/optional children).
     *
     * @param FormDataBlock $rootBlock The group root block
     * @param FormTheme $theme The form theme
     * @param FormConfig $config The full form configuration
     * @param ?string $instanceIndexVar Alpine index variable for the x-for loop ('index' by default)
     * @param ?FormLayoutSection $section The layout section that contains the group (title and micro-copy labels)
     * @param array $outerIndexVars Alpine variables of the enclosing group loops, outer to inner
     * @return string The generated HTML for the group
     */
    private function generateGroupHtml(FormDataBlock $rootBlock, FormTheme $theme, FormConfig $config, ?string $instanceIndexVar = null, ?FormLayoutSection $section = null, array $outerIndexVars = []): string {
        // Group presentation context comes from the layout section that contains the block (AWF Paso 4):
        // a group is displayed as a section, so its title and micro-copy labels belong to the section.
        $sectionTitle = ($section && $section->title !== '') ? $section->title : ($rootBlock->group_title ?: $rootBlock->text);
        $groupTitleExpression = json_encode($sectionTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($groupTitleExpression === false) $groupTitleExpression = '""';
        $groupTitleExpression = htmlspecialchars($groupTitleExpression, ENT_QUOTES, 'UTF-8');

        // The group's instance-template child is identified by its marker.
        // the persistent groupTemplate marker (legacy: the tab_item container).
        // Its title names the INSTANCES ("Template #N" / "Template"); fallback
        // to the group title for legacy layouts without the template child.
        $templateSection = null;
        if ($section !== null) {
            foreach ($section->elements as $el) {
                if ($el instanceof FormLayoutSection && (!empty($el->groupTemplate) || $el->containerType === 'tab_item')) { $templateSection = $el; break; }
            }
        }
        if ($templateSection === null) {
            // A nested head is detected from its own host section, not from the
            // designated group section: use the latter's template so instance
            // cards keep the group's card/panel flavor (border, radius, title).
            $designated = $this->findDesignatedGroupSectionFor($config->layout, $rootBlock->id);
            if ($designated !== null) {
                foreach ($designated->elements as $el) {
                    if ($el instanceof FormLayoutSection && !empty($el->groupTemplate)) { $templateSection = $el; break; }
                }
            }
        }
        $instanceBaseTitle = ($templateSection !== null && $templateSection->title !== '') ? $templateSection->title : $sectionTitle;
        $instanceTitleExpression = json_encode($instanceBaseTitle, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($instanceTitleExpression === false) $instanceTitleExpression = '""';
        $instanceTitleExpression = htmlspecialchars($instanceTitleExpression, ENT_QUOTES, 'UTF-8');
        $toggleLabel = htmlspecialchars(($section && $section->toggle_label !== '') ? $section->toggle_label : (translate('LBL_DATABLOCK_INCLUDE_LABEL_DEFAULT', 'stic_AWF_Forms') . " " . $sectionTitle), ENT_QUOTES, 'UTF-8');
        $addLabel = htmlspecialchars(($section && $section->add_button_label !== '') ? $section->add_button_label : str_replace('%s', $instanceBaseTitle, translate('LBL_DATABLOCK_ADD_LABEL_DEFAULT', 'stic_AWF_Forms')), ENT_QUOTES, 'UTF-8');
        $removeLabel = htmlspecialchars(($section && $section->remove_button_label !== '') ? $section->remove_button_label : translate('LBL_DATABLOCK_REMOVE_LABEL_DEFAULT', 'stic_AWF_Forms'), ENT_QUOTES, 'UTF-8');

        $maxInstances = $rootBlock->max_instances !== null ? (int)$rootBlock->max_instances : 'null';
        $isRepeatable = $rootBlock->isRepeatable();
        $isOptional = $rootBlock->isOptional();
        // Groups whose DESIGNATED section is a tabs container render their instances as DYNAMIC TABS
        $isTabsGroup = $section !== null && in_array($section->containerType, ['panel_tabs', 'card_tabs'], true);
        // Groups whose DESIGNATED section is an accordion container render their instances as ACCORDION ITEMS
        $isAccordionGroup = $section !== null && in_array($section->containerType, ['panel_accordion', 'card_accordion'], true);
        // Both tabs flavors render the same FLAT chrome for a group (see the
        // tabs branch below), so card_tabs no longer adds a card frame here.
        // Per-level variables (idx_l1 ... idx_lN) prevent nested-loop shadowing.
        // The level counts enclosing loops plus this group's own loop, if any.
        $instanceVar = 'idx_l' . (count($outerIndexVars) + ($instanceIndexVar !== null ? 1 : 0) + 1);
        // Full outer-to-inner index stack used to build grouped POST names.
        $indexStack = array_merge($outerIndexVars, [$instanceVar]);
        // The group's content lives INSIDE its own loop: the enclosing vars for
        // the content include the loop the group itself is inside (if any).
        $contentOuterVars = $instanceIndexVar !== null ? array_merge($outerIndexVars, [$instanceIndexVar]) : $outerIndexVars;

        // Direct children only (subgroup heads will be rendered recursively)
        $children = $config->getGroupChildren($rootBlock);

        // A SERVER-DATA optional group: the whole subtree draws no input, but the group has server-resolved fields. 
        // It renders as a SINGLE activation switch (no section title, no body)
        if (self::isServerDataOptionalGroup($rootBlock, $config)) {
            return $this->renderServerDataOptionalGroup($rootBlock, $section, $contentOuterVars, $config, $theme);
        }

        // Chrome-less single-box groups (STACKED panel/card flavor only): the
        // Single-box groups: the group container IS the only box — the
        // internal element template and the host section cards are suppressed
        // so ONE visible field renders directly, with its label identifying
        // the instance. More fields always keep the normal card wrapper,
        // whether the group is optional or repeatable. Tabs/accordion groups
        // keep their instance navigation in every case.
        $templateContentSections = ($templateSection !== null)
            ? array_filter($templateSection->elements, fn ($el) => $el instanceof FormLayoutSection)
            : [];
        $singleContentSection = count($children) === 0 && count($templateContentSections) === 1;
        $singleBoxGroup = $singleContentSection
            && self::countContentSectionVisibleFields(reset($templateContentSections), $config) === 1;

        // Alpine initialization:
        // - Optional: start inactive with empty instances []
        // - Mandatory (repeatable or simple): start active with one instance [{id:0}]
        $initialActive = $isOptional ? 'false' : 'true';
        $initialInstances = $isOptional ? '[]' : '[{ id: 0 }]';

        // Error activation: only the ACTIVE instance is visible (the others are
        // display:none), but client-side validation runs on every input
        // (submitForm -> validateInput -> checkValidity, which ignores
        // visibility). Without these handlers a required field left empty in a
        // non-active instance aborts the submit and paints its message inside
        // the hidden pane: the form silently refuses to send, with nothing the
        // user can see. Same contract as the regular tabs container: the pane
        // publishes its instance index and the owner of `activeTab` switches.
        $paneActivation = "@invalid.capture=\"const gp = \$event.target.closest('[data-awf-group-pane]'); if (gp && gp.closest('.awf-group-container') === \$el) activeTab = +gp.dataset.awfGroupPane; const gi = \$event.target.closest('[data-awf-group-item]'); if (gi && gi.closest('.awf-group-container') === \$el) openItem = +gi.dataset.awfGroupItem\" @awf-show-group-pane=\"if (\$event.target.closest('.awf-group-container') === \$el) activeTab = +\$event.detail\" @awf-show-group-item=\"if (\$event.target.closest('.awf-group-container') === \$el) openItem = +\$event.detail\"";
        // Stable JS hooks for AWF.setGroupOptional / isGroupOptional: the block
        // name plus the Wizard-optional flag (only optional groups may be
        // toggled programmatically — see getAwfHelperJs)
        $safeBlockName = htmlspecialchars($rootBlock->name, ENT_QUOTES, 'UTF-8');
        $optionalAttr = $isOptional ? " data-awf-optional='1'" : '';
        $html = "<div class='awf-group-container mb-4' data-awf-group='{$safeBlockName}'{$optionalAttr} x-data=\"{ active: {$initialActive}, nextInstanceId: 1, instances: {$initialInstances}, activeTab: 0, openItem: 0, titleOverrides: {}, titleOverrideFor: function (index, fallback) { var o = this.titleOverrides[index]; return (o === undefined || o === null) ? fallback : o; } }\" {$paneActivation}>" . $this->newLine('+');
        {
            // The group section's header (title/subtitle) is rendered by the
            // loop paths below (stacked cards) or by the tabs chrome — both
            // honor the section's showTitle flag (true by default).

            // 1. Optional activation switch: below the section title/subtitle, styled as a normal field.
            // The switch posts a REAL activation signal `_toggle_{BlockName}`:
            // scalar for a top-level optional group, indexed by the enclosing loop
            // variables for optional subgroups rendered inside a group loop.
            if ($isOptional) {
                $html .= $this->renderOptionalToggleSwitch($rootBlock, $toggleLabel, $contentOuterVars);
            }

            // 2. Instance Loop (visible if active)
            $displayStyle = $isOptional ? " style='display: none;'" : "";
            $html .= "<div x-show='active'{$displayStyle} x-transition>" . $this->newLine('+');
            {
                // --- DYNAMIC INSTANCE TABS: one tab + one pane per instance ---
                if ($isTabsGroup) {
                    $instanceTitle = $isRepeatable ? "{$instanceTitleExpression} + ' #' + (index + 1)" : $instanceTitleExpression;
                    // The element template's subtitle shows in gray inside each tab
                    $tabsSubtitle = ($templateSection !== null && $templateSection->subtitle !== '') ? htmlspecialchars($templateSection->subtitle, ENT_QUOTES, 'UTF-8') : '';
                    $tabsHtml = "<div class='awf-tabs-container' style='grid-column: 1 / -1;'>" . $this->newLine('+');
                    $tabsHtml .= "<div class='nav nav-tabs'>" . $this->newLine('+');
                    {
                        $tabsHtml .= "<template x-for='(instance, index) in instances' :key='instance.id'>" . $this->newLine('+');
                        {
                            $tabsHtml .= "<button type='button' class='nav-link' :class=\"activeTab === index ? 'active' : ''\" @click=\"activeTab = index; \$el.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })\" x-text=\"titleOverrideFor(index, {$instanceTitle})\"></button>" . $this->newLine();
                        }
                        $tabsHtml .= "</template>" . $this->newLine('-');
                        if ($isRepeatable) {
                            // The "add another" button looks like a BUTTON (not a tab):
                            // outline style, vertically centered at the end of the bar
                            $tabsHtml .= "<button type='button' class='btn btn-sm btn-outline-primary align-self-center ms-1' @click=\"instances.push({ id: nextInstanceId++ }); activeTab = instances.length - 1\" x-show=\"!{$maxInstances} || instances.length < {$maxInstances}\">" . $this->newLine('+');
                            {
                                $tabsHtml .= "<span>{$addLabel}</span>" . $this->newLine();
                            }
                            $tabsHtml .= "</button>" . $this->newLine('-');
                        }
                    }
                    $tabsHtml .= "</div>" . $this->newLine('-');
                    // Panes: one per instance
                    $tabsHtml .= "<div class='tab-content'>" . $this->newLine('+');
                    {
                        $tabsHtml .= "<template x-for='(instance, index) in instances' :key='instance.id'>" . $this->newLine('+');
                        {
                            $tabsHtml .= "<div class='tab-pane awf-instance-card' :data-awf-instance=\"{$instanceVar}\" x-data=\"{ {$instanceVar}: index }\" :data-awf-group-pane='index' :style=\"'display: ' + (activeTab === index ? 'block' : 'none')\">" . $this->newLine('+');
                            {
                                // The pane content is boxed in the SAME card a
                                // plain tab pane uses, with the subtitle as the
                                // card's first child, so a group's tab looks the
                                // same as a section's tab. The user chose this
                                // deliberately: visual parity between group tabs
                                // and plain tabs matters more than avoiding a
                                // nested card when the element template is itself
                                // a card. The card keeps its top border, so a
                                // lone tab is still delimited (see the plain pane).
                                $tabsHtml .= "<div class='card awf-section-card rounded-top-0 p-3'>" . $this->newLine('+');
                                {
                                    if ($isRepeatable || $tabsSubtitle !== '') {
                                        $tabsHtml .= "<div class='d-flex justify-content-between align-items-center mb-2'>" . $this->newLine('+');
                                        {
                                            if ($tabsSubtitle !== '') {
                                                $tabsHtml .= "<div class='awf-section-subtitle text-muted' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$tabsSubtitle}</div>" . $this->newLine();
                                            } else {
                                                $tabsHtml .= "<div></div>" . $this->newLine();
                                            }
                                            if ($isRepeatable) {
                                                $tabsHtml .= "<button type='button' class='btn btn-sm btn-outline-danger' x-show='index > 0' @click=\"instances = instances.filter(i => i !== instance); if (activeTab >= instances.length) activeTab = Math.max(0, instances.length - 1)\">" . $this->newLine('+');
                                                {
                                                    $tabsHtml .= "<span>{$removeLabel}</span>" . $this->newLine();
                                                }
                                                $tabsHtml .= "</button>" . $this->newLine('-');
                                            }
                                        }
                                        $tabsHtml .= "</div>" . $this->newLine('-');
                                    }
                                    // The element TEMPLATE owns the layout of the
                                    // content (its host sections), so it is what we
                                    // pass; without it the fallback renders the root
                                    // block panel + its direct children.
                                    $tabsHtml .= $this->renderGroupInstanceContent($rootBlock, $templateSection, $children, $config, $theme, $instanceVar, $contentOuterVars) . $this->newLine();
                                }
                                $tabsHtml .= "</div>" . $this->newLine('-');
                            }
                            $tabsHtml .= "</div>" . $this->newLine('-');
                        }
                        $tabsHtml .= "</template>" . $this->newLine('-');
                    }
                    $tabsHtml .= "</div>" . $this->newLine('-');
                    $tabsHtml .= "</div>" . $this->newLine('-');

                    // Group tabs use the SAME chrome as a plain tab section, so a
                    // group's tabs are indistinguishable from a section's tabs
                    // (same frame, same header, same padding, same borders):
                    // card_tabs -> .card + .card-header + .card-body,
                    // panel_tabs -> flat panel + h4 header + <hr> + .card-body.
                    $isCardTabsGroup = $section !== null && $section->containerType === 'card_tabs';
                    // Collapsible support: a tabs GROUP honors isCollapsible just
                    // like a plain tab section and a stacked instance group, so the
                    // flag never behaves differently depending on the containerType.
                    // A tabs GROUP honors showTitle exactly like a plain tabs section: with the
                    // title off there is NO header at all (no empty .card-header,
                    // no orphan <hr>), just the tab bar and its panes.
                    $hasTabsGroupHeader = $section !== null && $section->showTitle && ($section->title !== '' || $section->subtitle !== '');
                    $isCollapsibleTabsGroup = $section !== null && !empty($section->isCollapsible) && $hasTabsGroupHeader;
                    $tabsGroupStartOpen = ($section !== null && empty($section->isCollapsed)) ? 'true' : 'false';
                    $tabsGroupBodyId = 'awf_sect_' . md5(($section !== null ? $section->title : '') . '_' . $rootBlock->id . '_tabs');
                    $tabsGroupXData = $isCollapsibleTabsGroup ? "x-data=\"{ open: {$tabsGroupStartOpen} }\" @invalid.capture=\"open = true\"" : "";
                    $tabsGroupClick = $isCollapsibleTabsGroup ? "@click='open = !open'" : "";
                    $tabsGroupCursor = $isCollapsibleTabsGroup ? "cursor: pointer;" : "";
                    $tabsGroupToggleBtn = '';
                    if ($isCollapsibleTabsGroup) {
                        $tabsGroupToggleBtn = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$tabsGroupBodyId}'>" . $this->newLine('+');
                        {
                            $tabsGroupToggleBtn .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
                        }
                        $tabsGroupToggleBtn .= "</button>" . $this->newLine('-');
                    }
                    if ($isCardTabsGroup) {
                        $html .= "<div class='card mt-2' {$tabsGroupXData} style='height: auto !important;'>" . $this->newLine('+');
                    } else {
                        $html .= "<div class='card awf-section-panel' {$tabsGroupXData} style='height: auto !important;'>" . $this->newLine('+');
                    }
                    {
                        if ($hasTabsGroupHeader) {
                            if ($isCardTabsGroup) {
                                $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$tabsGroupClick} style='{$tabsGroupCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        if ($section->title !== '') $html .= "<span>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</span>" . $this->newLine();
                                        if ($section->subtitle !== '') $html .= "<span class='awf-section-subtitle text-muted d-block mt-1' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>" . htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8') . "</span>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= $tabsGroupToggleBtn . $this->newLine();
                                }
                                $html .= "</div>" . $this->newLine('-');
                            } else {
                                $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$tabsGroupClick} style='{$tabsGroupCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        if ($section->title !== '') $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</h4>" . $this->newLine();
                                        if ($section->subtitle !== '') $html .= "<div class='awf-section-subtitle text-muted mt-1' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>" . htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8') . "</div>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= $tabsGroupToggleBtn . $this->newLine();
                                }
                                $html .= "</div>" . $this->newLine('-');
                                // The <hr> belongs to the panel header only
                                $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                            }
                        }
                        $tabsGroupShowAttr = $isCollapsibleTabsGroup ? " id='{$tabsGroupBodyId}' x-show='open' x-transition" : "";
                        $html .= "<div class='card-body'{$tabsGroupShowAttr}>" . $this->newLine('+');
                        {
                            $html .= $tabsHtml;
                        }
                        $html .= "</div>" . $this->newLine('-');
                    }
                    $html .= "</div>" . $this->newLine('-');
                } else if ($isAccordionGroup) {
                    // --- DYNAMIC INSTANCE ACCORDION: one item per instance, only
                    //     one open at a time (`openItem`). Mirrors the tabs group:
                    //     same chrome, same add/remove controls ---
                    $instanceTitle = $isRepeatable ? "{$instanceTitleExpression} + ' #' + (index + 1)" : $instanceTitleExpression;
                    $accSubtitle = ($templateSection !== null && $templateSection->subtitle !== '') ? htmlspecialchars($templateSection->subtitle, ENT_QUOTES, 'UTF-8') : '';
                    $accHtml = "<div class='awf-accordion' style='grid-column: 1 / -1;'>" . $this->newLine('+');
                    {
                        $accHtml .= "<template x-for='(instance, index) in instances' :key='instance.id'>" . $this->newLine('+');
                        {
                            $accHtml .= "<div class='awf-accordion-item' :data-awf-group-item='index'>" . $this->newLine('+');
                            {
                                $accHtml .= "<div class='awf-accordion-header' :class=\"openItem === index ? 'is-open' : ''\" @click=\"openItem = (openItem === index ? null : index)\" style='cursor: pointer;'>" . $this->newLine('+');
                                {
                                    $accHtml .= "<span class='awf-accordion-title' x-text=\"titleOverrideFor(index, {$instanceTitle})\"></span>" . $this->newLine();
                                    $accHtml .= "<span class='d-flex align-items-center gap-2'>" . $this->newLine();
                                    if ($isRepeatable) {
                                        $accHtml .= "<button type='button' class='btn btn-sm btn-outline-danger' x-show='index > 0' @click.stop=\"instances = instances.filter(i => i !== instance); if (activeTab >= instances.length) activeTab = Math.max(0, instances.length - 1); if (openItem >= instances.length) openItem = Math.max(0, instances.length - 1)\">" . $this->newLine('+');
                                        {
                                            $accHtml .= "<span>{$removeLabel}</span>" . $this->newLine();
                                        }
                                        $accHtml .= "</button>" . $this->newLine('-');
                                    }
                                    $accHtml .= "<span class='awf-accordion-chevron' :class=\"openItem === index ? 'open' : ''\"></span>" . $this->newLine();
                                    $accHtml .= "</span>" . $this->newLine();
                                }
                                $accHtml .= "</div>" . $this->newLine('-');
                                $accHtml .= "<div class='awf-accordion-body awf-instance-card' :data-awf-instance=\"{$instanceVar}\" x-show='openItem === index' x-transition x-data=\"{ {$instanceVar}: index }\">" . $this->newLine('+');
                                {
                                    if ($accSubtitle !== '') $accHtml .= "<div class='awf-section-subtitle text-muted mb-2' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$accSubtitle}</div>" . $this->newLine();
                                    $accHtml .= $this->renderGroupInstanceContent($rootBlock, $templateSection, $children, $config, $theme, $instanceVar, $contentOuterVars) . $this->newLine();
                                }
                                $accHtml .= "</div>" . $this->newLine('-');
                            }
                            $accHtml .= "</div>" . $this->newLine('-');
                        }
                        $accHtml .= "</template>" . $this->newLine('-');
                        if ($isRepeatable) {
                            $accHtml .= "<div class='p-2'>" . $this->newLine('+');
                            {
                                $accHtml .= "<button type='button' class='btn btn-sm btn-outline-primary' @click=\"instances.push({ id: nextInstanceId++ }); openItem = instances.length - 1\" x-show=\"!{$maxInstances} || instances.length < {$maxInstances}\">" . $this->newLine('+');
                                {
                                    $accHtml .= "<span>{$addLabel}</span>" . $this->newLine();
                                }
                                $accHtml .= "</button>" . $this->newLine('-');
                            }
                            $accHtml .= "</div>" . $this->newLine('-');
                        }
                    }
                    $accHtml .= "</div>" . $this->newLine('-');

                    // Same chrome as the tabs group (card_accordion -> .card +
                    // .card-header + .card-body; panel_accordion -> flat panel +
                    // h4 header + <hr> + .card-body), honoring showTitle and
                    // isCollapsible exactly like a plain accordion section.
                    $isCardAccordionGroup = $section !== null && $section->containerType === 'card_accordion';
                    $hasAccGroupHeader = $section !== null && $section->showTitle && ($section->title !== '' || $section->subtitle !== '');
                    $isCollapsibleAccGroup = $section !== null && !empty($section->isCollapsible) && $hasAccGroupHeader;
                    $accGroupStartOpen = ($section !== null && empty($section->isCollapsed)) ? 'true' : 'false';
                    $accGroupBodyId = 'awf_sect_' . md5(($section !== null ? $section->title : '') . '_' . $rootBlock->id . '_accordion');
                    $accGroupXData = $isCollapsibleAccGroup ? "x-data=\"{ open: {$accGroupStartOpen} }\" @invalid.capture=\"open = true\"" : "";
                    $accGroupClick = $isCollapsibleAccGroup ? "@click='open = !open'" : "";
                    $accGroupCursor = $isCollapsibleAccGroup ? "cursor: pointer;" : "";
                    $accGroupToggleBtn = '';
                    if ($isCollapsibleAccGroup) {
                        $accGroupToggleBtn = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$accGroupBodyId}'>" . $this->newLine('+');
                        {
                            $accGroupToggleBtn .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
                        }
                        $accGroupToggleBtn .= "</button>" . $this->newLine('-');
                    }
                    if ($isCardAccordionGroup) {
                        $html .= "<div class='card mt-2' {$accGroupXData} style='height: auto !important;'>" . $this->newLine('+');
                    } else {
                        $html .= "<div class='card awf-section-panel' {$accGroupXData} style='height: auto !important;'>" . $this->newLine('+');
                    }
                    {
                        if ($hasAccGroupHeader) {
                            if ($isCardAccordionGroup) {
                                $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$accGroupClick} style='{$accGroupCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        if ($section->title !== '') $html .= "<span>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</span>" . $this->newLine();
                                        if ($section->subtitle !== '') $html .= "<span class='awf-section-subtitle text-muted d-block mt-1' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>" . htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8') . "</span>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= $accGroupToggleBtn . $this->newLine();
                                }
                                $html .= "</div>" . $this->newLine('-');
                            } else {
                                $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$accGroupClick} style='{$accGroupCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        if ($section->title !== '') $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</h4>" . $this->newLine();
                                        if ($section->subtitle !== '') $html .= "<div class='awf-section-subtitle text-muted mt-1' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>" . htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8') . "</div>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= $accGroupToggleBtn . $this->newLine();
                                }
                                $html .= "</div>" . $this->newLine('-');
                                $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                            }
                        }
                        $accGroupShowAttr = $isCollapsibleAccGroup ? " id='{$accGroupBodyId}' x-show='open' x-transition" : "";
                        $html .= "<div class='card-body'{$accGroupShowAttr}>" . $this->newLine('+');
                        {
                            $html .= $accHtml;
                        }
                        $html .= "</div>" . $this->newLine('-');
                    }
                    $html .= "</div>" . $this->newLine('-');
                } else {
                // --- STACKED INSTANCE CARDS (panel/card parents): the section's
                //     flavor (panel = flat header + hr; card = .card frame with
                //     header) and its collapsible flag are honored, mirroring the
                //     plain section chrome ---
                $isCardGroup = $section !== null && $section->containerType === 'card';
                $isCollapsibleGroup = $section !== null && !empty($section->isCollapsible);
                $groupStartOpen = ($section !== null && empty($section->isCollapsed)) ? 'true' : 'false';
                $groupBodyId = 'awf_sect_' . md5(($section !== null ? $section->title : '') . '_' . $rootBlock->id);
                $groupXData = $isCollapsibleGroup ? "x-data=\"{ open: {$groupStartOpen} }\" @invalid.capture=\"open = true\" style='height: auto !important;'" : "";
                $groupContainerClass = $isCardGroup ? 'awf-section-card' : 'awf-section-panel';
                $html .= "<div class='card {$groupContainerClass}' {$groupXData}>" . $this->newLine('+');
                {
                    $hasGroupTitle = $section !== null && $section->showTitle && ($section->title !== '' || $section->subtitle !== '');
                    if ($hasGroupTitle) {
                        $groupToggleBtn = '';
                        $groupCursor = '';
                        $groupClick = '';
                        if ($isCollapsibleGroup) {
                            $groupCursor = "cursor: pointer;";
                            $groupClick = "@click='open = !open'";
                            $groupToggleBtn = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()' aria-controls='{$groupBodyId}'>" . $this->newLine('+');
                            {
                                $groupToggleBtn .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
                            }
                            $groupToggleBtn .= "</button>" . $this->newLine('-');
                        }
                        if ($isCardGroup) {
                            $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$groupClick} style='{$groupCursor}'>" . $this->newLine('+');
                            {
                                $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                {
                                    if ($section->title !== '') $html .= "<span>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</span>" . $this->newLine();
                                    if ($section->subtitle !== '') {
                                        $parsedSubtitle = htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8');
                                        $marginTop = ($section->title !== '') ? 'mt-1' : '';
                                        $html .= "<span class='awf-section-subtitle text-muted d-block {$marginTop}' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>{$parsedSubtitle}</span>" . $this->newLine();
                                    }
                                }
                                $html .= "</div>" . $this->newLine('-');
                                $html .= $groupToggleBtn . $this->newLine();
                            }
                            $html .= "</div>" . $this->newLine('-');
                        } else {
                            $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$groupClick} style='{$groupCursor}'>" . $this->newLine('+');
                            {
                                $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                {
                                    if ($section->title !== '') $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0'>" . htmlspecialchars($section->title, ENT_QUOTES, 'UTF-8') . "</h4>" . $this->newLine();
                                    if ($section->subtitle !== '') {
                                        $parsedSubtitle = htmlspecialchars($section->subtitle, ENT_QUOTES, 'UTF-8');
                                        $marginTop = ($section->title !== '') ? 'mt-1' : '';
                                        $html .= "<div class='awf-section-subtitle text-muted {$marginTop}' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$parsedSubtitle}</div>" . $this->newLine();
                                    }
                                }
                                $html .= "</div>" . $this->newLine('-');
                                $html .= $groupToggleBtn . $this->newLine();
                            }
                            $html .= "</div>" . $this->newLine('-');
                            $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                        }
                    }
                    $groupShowAttr = $isCollapsibleGroup ? "id='{$groupBodyId}' x-show='open' x-transition" : "";
                    $html .= "<div class='card-body' {$groupShowAttr}>" . $this->newLine('+');
                    {
                    if ($singleBoxGroup) {
                        // Single-box group: the group container is the ONLY box
                        // for the root block — the internal template card and
                        // the host card are suppressed, so its single visible
                        // field renders directly (optional or repeatable).
                        // The content section renders CHROME-LESS (not
                        // `renderBlockInstanceFields`) so its NESTED subsections
                        // (user structure inside the host) are still rendered with
                        // their own chrome instead of being dropped.
                        // The `x-for` + `x-data` bridge is kept: it HIDES the
                        // content while an optional group is inactive AND
                        // defines the instance index variable the field uses.
                        // Dropping it left the field with an undefined idx_lN
                        // (Alpine "idx_lN is not defined") in nested groups.
                        $html .= "<template x-for='(instance, index) in instances' :key='instance.id'>" . $this->newLine('+');
                        {
                            if ($isRepeatable) {
                                // Bare single-field groups keep an inline remove control.
                                $html .= "<div class='awf-instance-card d-flex align-items-start gap-2' :data-awf-instance=\"{$instanceVar}\" x-data=\"{ {$instanceVar}: index }\">" . $this->newLine('+');
                                {
                                    $html .= "<div class='flex-grow-1'>" . $this->newLine('+');
                                    {
                                        $contentSection = reset($templateContentSections);
                                        if ($contentSection instanceof FormLayoutSection) {
                                            $html .= $this->renderSectionNode($contentSection, $config, $theme, $instanceVar, $rootBlock->id, $contentOuterVars, false);
                                        } else {
                                            $html .= $this->renderBlockInstanceFields($rootBlock, $theme, $instanceVar, $contentOuterVars);
                                        }
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= "<button type='button' class='btn btn-sm btn-outline-danger' x-show='index > 0' @click=\"instances = instances.filter(i => i !== instance)\">{$removeLabel}</button>" . $this->newLine();
                                }
                                $html .= "</div>" . $this->newLine('-');
                            } else {
                                $html .= "<div class='awf-instance-card' :data-awf-instance=\"{$instanceVar}\" x-data=\"{ {$instanceVar}: index }\">" . $this->newLine('+');
                                {
                                    $contentSection = reset($templateContentSections);
                                    if ($contentSection instanceof FormLayoutSection) {
                                        $html .= $this->renderSectionNode($contentSection, $config, $theme, $instanceVar, $rootBlock->id, $contentOuterVars, false);
                                    } else {
                                        $html .= $this->renderBlockInstanceFields($rootBlock, $theme, $instanceVar, $contentOuterVars);
                                    }
                                }
                                $html .= "</div>" . $this->newLine('-');
                            }
                        }
                        $html .= "</template>" . $this->newLine('-');
                        if ($isRepeatable) {
                            // Add-instances button: in this bare representation it lives
                            // right after the instances, like in the card path
                            $html .= "<button type='button' class='btn btn-sm btn-outline-primary awf-add-instance-btn mt-1' " .
                                    "@click=\"instances.push({ id: nextInstanceId++ })\" " .
                                    "x-show=\"!{$maxInstances} || instances.length < {$maxInstances}\">" . $this->newLine('+');
                            {
                                $html .= "<span>{$addLabel}</span>" . $this->newLine();
                            }
                            $html .= "</button>" . $this->newLine('-');
                        }
                    } else {
                    // Per-instance chrome: the element TEMPLATE's own card IS the
                    // instance card — the header shows the instance title
                    // ("Template #N"), and the template's flavor (panel/card) and
                    // collapsible properties apply like a normal collapsible card.
                    // Fallback (legacy layouts without a template child): the plain
                    // instance card with the title in a simple card-header.
                    $tIsCard = $templateSection !== null && $templateSection->containerType === 'card';
                    $tCollapsible = $templateSection !== null && !empty($templateSection->isCollapsible);
                    $tStartOpen = ($templateSection !== null && empty($templateSection->isCollapsed)) ? 'true' : 'false';
                    $tSubtitle = ($templateSection !== null && $templateSection->subtitle !== '') ? htmlspecialchars($templateSection->subtitle, ENT_QUOTES, 'UTF-8') : '';
                    $instanceXData = $tCollapsible
                        ? "x-data=\"{ {$instanceVar}: index, open: {$tStartOpen} }\" @invalid.capture=\"open = true\""
                        : "x-data=\"{ {$instanceVar}: index }\"";
                    // Use the template's normal card frame.
                    $instanceStyle = $tCollapsible ? 'height: auto !important;' : '';
                    $instanceStyleAttr = $instanceStyle !== '' ? " style='{$instanceStyle}'" : '';
                    $instanceTitle = $isRepeatable ? "{$instanceTitleExpression} + ' #' + ({$instanceVar} + 1)" : $instanceTitleExpression;
                $html .= "<template x-for='(instance, index) in instances' :key='instance.id'>" . $this->newLine('+');
                {
                    $html .= "<div class='card " . ($tIsCard ? 'awf-section-card' : 'awf-section-panel') . " awf-instance-card mb-3' :data-awf-instance=\"{$instanceVar}\" {$instanceXData}{$instanceStyleAttr}>" . $this->newLine('+');
                    {
                        if ($templateSection !== null) {
                            // Template chrome as the instance chrome
                            $instToggleBtn = '';
                            $instCursor = '';
                            $instClick = '';
                            if ($tCollapsible) {
                                $instCursor = "cursor: pointer;";
                                $instClick = "@click='open = !open'";
                                $instToggleBtn = "<button type='button' class='btn btn-sm btn-link text-decoration-none text-reset p-0 ms-2' @click.stop='open = !open' :aria-expanded='open.toString()'>" . $this->newLine('+');
                                {
                                    $instToggleBtn .= "<span class='awf-icon-toggle' :class=\"open ? 'open' : ''\"></span>" . $this->newLine();
                                }
                                $instToggleBtn .= "</button>" . $this->newLine('-');
                            }
                            // Remove button: ONLY for repeatable groups, and only if index > 0
                            $instRemoveBtn = '';
                            if ($isRepeatable) {
                                $instRemoveBtn = "<button type='button' class='btn btn-sm btn-outline-danger' x-show='index > 0' @click=\"instances = instances.filter(i => i !== instance)\">" . $this->newLine('+');
                                {
                                    $instRemoveBtn .= "<span>{$removeLabel}</span>" . $this->newLine();
                                }
                                $instRemoveBtn .= "</button>" . $this->newLine('-');
                            }
                            if ($tIsCard) {
                                $html .= "<div class='card-header awf-section-title-card d-flex justify-content-between align-items-center' {$instClick} style='{$instCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        $html .= "<span x-text=\"titleOverrideFor(index, {$instanceTitle})\"></span>" . $this->newLine();
                                        if ($tSubtitle !== '') $html .= "<span class='awf-section-subtitle text-muted d-block mt-1' style='font-size: 0.85em; font-weight: normal; line-height: 1.4;'>{$tSubtitle}</span>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= "<div class='d-flex align-items-center gap-2'>" . $this->newLine('+');
                                    {
                                        $html .= $instRemoveBtn . $this->newLine();
                                        $html .= $instToggleBtn . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                }
                                $html .= "</div>" . $this->newLine('-');
                            } else {
                                $html .= "<div class='awf-section-header-panel d-flex justify-content-between align-items-center' {$instClick} style='{$instCursor}'>" . $this->newLine('+');
                                {
                                    $html .= "<div class='awf-section-title-wrapper'>" . $this->newLine('+');
                                    {
                                        $html .= "<h4 class='awf-section-title-panel mb-0 border-0 pb-0' x-text=\"titleOverrideFor(index, {$instanceTitle})\"></h4>" . $this->newLine();
                                        if ($tSubtitle !== '') $html .= "<div class='awf-section-subtitle text-muted mt-1' style='font-size: 0.9em; font-weight: normal; line-height: 1.4;'>{$tSubtitle}</div>" . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                    $html .= "<div class='d-flex align-items-center gap-2'>" . $this->newLine('+');
                                    {
                                        $html .= $instRemoveBtn . $this->newLine();
                                        $html .= $instToggleBtn . $this->newLine();
                                    }
                                    $html .= "</div>" . $this->newLine('-');
                                }
                                $html .= "</div>" . $this->newLine('-');
                                $html .= "<hr class='mt-1 mb-3' style='opacity: 0.15'>" . $this->newLine();
                            }
                            $instShowAttr = $tCollapsible ? "x-show='open' x-transition" : "";
                            $html .= "<div class='card-body' {$instShowAttr}>" . $this->newLine('+');
                            {
                                $html .= $this->renderGroupInstanceContent($rootBlock, $templateSection ?? $section, $children, $config, $theme, $instanceVar, $contentOuterVars);
                            }
                            $html .= "</div>" . $this->newLine('-');
                        } else {
                            // Legacy fallback: plain instance card (also borderless,
                            // without a tinted background)
                            $html .= "<div class='card-header d-flex justify-content-between align-items-center py-2'>" . $this->newLine('+');
                            {
                                $html .= "<span class='fw-bold text-secondary' x-text=\"titleOverrideFor(index, {$instanceTitle})\"></span>" . $this->newLine();
                                if ($isRepeatable) {
                                    $html .= "<button type='button' class='btn btn-sm btn-outline-danger' x-show='index > 0' @click=\"instances = instances.filter(i => i !== instance)\">" . $this->newLine('+');
                                    {
                                        $html .= "<span>{$removeLabel}</span>" . $this->newLine();
                                    }
                                    $html .= "</button>" . $this->newLine('-');
                                }
                            }
                            $html .= "</div>" . $this->newLine('-');
                            $html .= "<div class='card-body'>" . $this->newLine('+');
                            {
                                $html .= $this->renderGroupInstanceContent($rootBlock, $templateSection ?? $section, $children, $config, $theme, $instanceVar, $contentOuterVars);
                            }
                            $html .= "</div>" . $this->newLine('-');
                        }
                    }
                    $html .= "</div>" . $this->newLine('-');
                }
                $html .= "</template>" . $this->newLine('-');

                // 3. Add more instances button (ONLY for repeatable groups)
                if ($isRepeatable) {
                    $html .= "<button type='button' class='btn btn-sm btn-outline-primary awf-add-instance-btn mt-1' " .
                            "@click=\"instances.push({ id: nextInstanceId++ })\" " .
                            "x-show=\"!{$maxInstances} || instances.length < {$maxInstances}\">" . $this->newLine('+');
                    {
                        $html .= "<span>{$addLabel}</span>" . $this->newLine();
                    }
                    $html .= "</button>" . $this->newLine('-');
                }
                    } // end single-box-group else
                    }
                    $html .= "</div>" . $this->newLine('-');
                }
                $html .= "</div>" . $this->newLine('-');
                } // end stacked-cards path (panel/card parents)
            }
            $html .= "</div>" . $this->newLine('-');
        }
        $html .= "</div>" . $this->newLine('-');

        return $html;
    }

    /**
     * Builds the CONTENT of one group instance: the group section's children
     * (nested sections, blocks and fields) rendered instance-aware, plus the
     * fallbacks (root panel when the section holds no root representation, and
     * the flat rendering when the section has no nested sections).
     */
    private function renderGroupInstanceContent(FormDataBlock $rootBlock, ?FormLayoutSection $section, array $children, FormConfig $config, FormTheme $theme, string $instanceVar, array $contentOuterVars): string {
        $inner = '';
        $hasRootRepresentation = $section !== null && self::sectionContainsElementForBlock($section, $rootBlock->id);
        if ($section) {
            // Render the group's content sections through the SAME helper a plain
            // section uses: it wraps them in `.awf-grid-sections` (the grid gap
            // that spaces the cards). Concatenating them directly left the group
            // instance cards stuck together (no gap) while a normal section's
            // tabs showed the correct spacing.
            $inner = $this->renderSectionChildren($section, $config, $theme, $instanceVar, $rootBlock->id, $contentOuterVars);
        }
        if ($section !== null && !$hasRootRepresentation) {
            $rootPanel = $this->renderBlockInstancePanel($rootBlock, $theme, $instanceVar, $contentOuterVars);
            if ($rootPanel !== '') $inner = $rootPanel . $inner;
        }

        // Older or manually edited configurations can leave the group template
        // empty, or a legacy host can contain only the root element. In
        // those cases render children not already represented; otherwise a
        // hidden-only root input can suppress visible members. Designated group
        // templates keep their existing representation to avoid duplicates.
        $isLegacyHost = $section !== null
            && empty($section->groupTemplate)
            && self::sectionContainsElementForBlock($section, $rootBlock->id);
        if ($section !== null && (empty($section->elements) || $isLegacyHost)) {
            foreach ($children as $childBlock) {
                if (self::sectionContainsElementForBlock($section, $childBlock->id)) continue;
                if (!self::groupSubtreeHasRenderableInputs($childBlock, $config)
                    && !self::isServerDataOptionalGroup($childBlock, $config)) {
                    continue;
                }
                $childHasChildren = !empty($config->getGroupChildren($childBlock));
                $childIsGroupHead = $childBlock->isRepeatable() || $childBlock->isOptional() || $childHasChildren;
                if ($childIsGroupHead) {
                    $inner .= $this->generateGroupHtml($childBlock, $theme, $config, $instanceVar, null, $contentOuterVars);
                } else {
                    $inner .= $this->renderBlockInstancePanel($childBlock, $theme, $instanceVar, $contentOuterVars);
                }
            }
        }

        if (trim($inner) !== '') {
            return $inner;
        }
        // Fallback: flat rendering (root panel + children) for structures
        // without nested sections
        $inner = $this->renderBlockInstancePanel($rootBlock, $theme, $instanceVar, $contentOuterVars);
        foreach ($children as $childBlock) {
            if (!self::groupSubtreeHasRenderableInputs($childBlock, $config)) continue;
            $childHasChildren = !empty($config->getGroupChildren($childBlock));
            $childIsGroupHead = $childBlock->isRepeatable() || $childBlock->isOptional() || $childHasChildren;
            if ($childIsGroupHead) {
                $inner .= $this->generateGroupHtml($childBlock, $theme, $config, $instanceVar, null, $contentOuterVars);
            } elseif ($childBlock->isOptional()) {
                $childTitle = htmlspecialchars(translate('LBL_DATABLOCK_INCLUDE_LABEL_DEFAULT', 'stic_AWF_Forms') . " " . $childBlock->text, ENT_QUOTES, 'UTF-8');
                $inner .= "<div class='awf-child-optional-wrapper my-3 p-2 border rounded bg-light' x-data='{ includeChild: false }'>" . $this->newLine('+');
                {
                    $inner .= "<div class='form-check form-switch mb-0'>" . $this->newLine('+');
                    {
                        // Per-instance activation signal `_toggle_{Child}[index]`
                        $inner .= "<input class='form-check-input' type='checkbox' role='switch' :id=\"'child_switch_{$childBlock->id}_' + {$instanceVar}\" :name=\"'_toggle_{$childBlock->name}[' + {$instanceVar} + ']'\" value='1' x-model='includeChild'>" . $this->newLine();
                        $inner .= "<label class='form-check-label fw-bold text-secondary small' :for=\"'child_switch_{$childBlock->id}_' + {$instanceVar}\">{$childTitle}</label>" . $this->newLine();
                    }
                    $inner .= "</div>" . $this->newLine('-');
                    $inner .= "<template x-if='includeChild'>" . $this->newLine('+');
                    {
                        $inner .= "<div class='mt-2'>" . $this->newLine('+');
                        {
                            $inner .= $this->renderBlockInstancePanel($childBlock, $theme, $instanceVar, $contentOuterVars);
                        }
                        $inner .= "</div>" . $this->newLine('-');
                    }
                    $inner .= "</template>" . $this->newLine('-');
                }
                $inner .= "</div>" . $this->newLine('-');
            } else {
                $inner .= $this->renderBlockInstancePanel($childBlock, $theme, $instanceVar, $contentOuterVars);
            }
        }
        return $inner;
    }

    /**
     * Renders a structured panel (.awf-block-panel) for a DataBlock with STATIC field names
     * (no instance index). Used for children of simple (non-repeatable, non-optional) groups.
     *
     * @param FormDataBlock $block The data block to render
     * @param FormTheme $theme The form theme
     * @return string Generated HTML for the block panel
     */
    private function renderBlockPanel(FormDataBlock $block, FormTheme $theme, ?string $instanceIndexVar = null, array $outerIndexVars = []): string {
        if (!self::blockHasRenderableInputs($block)) return "";
        if (!self::blockHasRenderableFields($block)) {
            $html = '';
            foreach ($block->fields as $field) {
                if ($field->type_field === DataBlockFieldType::FIXED) continue;
                $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
            }
            return $html;
        }
        $blockTitle = htmlspecialchars($block->text, ENT_QUOTES, 'UTF-8');

        $html = "<div class='awf-block-panel mb-3'>" . $this->newLine('+');
        {
            $html .= "<h5 class='awf-block-title text-dark'>{$blockTitle}</h5>" . $this->newLine();
            $html .= "<div class='awf-grid-fields'>" . $this->newLine('+');
            {
                foreach ($block->fields as $field) {
                    if ($field->type_field === DataBlockFieldType::FIXED) continue;
                    $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
                }
            }
            $html .= "</div>" . $this->newLine('-');
        }
        $html .= "</div>" . $this->newLine('-');

        return $html;
    }

    /**
     * Renders a structured panel (.awf-block-panel) for a DataBlock inside a group instance,
     * containing the block title and its grid of fields using instance-aware rendering.
     *
     * @param FormDataBlock $block The data block to render
     * @param FormTheme $theme The form theme
     * @param string $instanceIndexVar Alpine.js index variable name (e.g. 'index')
     * @return string Generated HTML for the block panel
     */
    private function renderBlockInstancePanel(FormDataBlock $block, FormTheme $theme, string $instanceIndexVar, array $outerIndexVars = []): string {
        // Blocks without visible fields still need an instance marker.
        if (!self::blockHasRenderableFields($block)) {
            return $this->renderBlockInstanceFields($block, $theme, $instanceIndexVar, $outerIndexVars);
        }
        $blockTitle = htmlspecialchars($block->text, ENT_QUOTES, 'UTF-8');

        $html = "<div class='awf-block-panel mb-3'>" . $this->newLine('+');
        {
            $html .= "<h5 class='awf-block-title text-dark'>{$blockTitle}</h5>" . $this->newLine();
            $html .= $this->renderBlockInstanceFields($block, $theme, $instanceIndexVar, $outerIndexVars);
        }
        $html .= "</div>" . $this->newLine('-');

        return $html;
    }

    /** Emits a hidden row marker for every group instance, even without fields. */
    private function renderBlockInstanceMarker(FormDataBlock $block, string $instanceIndexVar, array $outerIndexVars): string {
        $vars = array_merge($outerIndexVars, [$instanceIndexVar]);
        $nameExpr = "'{$block->name}[' + " . implode(" + '][' + ", $vars) . " + '][_awf_server_data]'";
        return "<input type='hidden' :name=\"{$nameExpr}\" value='1'>" . $this->newLine();
    }

    /** Renders instance fields without adding another block panel. */
    private function renderBlockInstanceFields(FormDataBlock $block, FormTheme $theme, string $instanceIndexVar, array $outerIndexVars = []): string {
        $marker = $this->renderBlockInstanceMarker($block, $instanceIndexVar, $outerIndexVars);
        if (!self::blockHasRenderableInputs($block)) {
            return $marker;
        }
        if (!self::blockHasRenderableFields($block)) {
            $html = $marker;
            foreach ($block->fields as $field) {
                if ($field->type_field === DataBlockFieldType::FIXED) continue;
                $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
            }
            return $html;
        }
        $html = $marker . "<div class='awf-grid-fields'>" . $this->newLine('+');
        {
            foreach ($block->fields as $field) {
                if ($field->type_field === DataBlockFieldType::FIXED) {
                    continue;
                }
                // Render fields for the current instance using the instance index variable
                $html .= $this->renderField($field, $theme, $instanceIndexVar, $outerIndexVars);
            }
        }
        $html .= "</div>" . $this->newLine('-');

        return $html;
    }

    /**
     * Whether the section's whole subtree hosts ONLY elements of the given
     * block (a dedicated per-block host section).
     */
    private static function sectionIsDedicatedBlockHost(FormLayoutSection $section, string $blockId): bool {
        foreach ($section->elements as $el) {
            if ($el instanceof FormLayoutSection) {
                if (!self::sectionIsDedicatedBlockHost($el, $blockId)) return false;
            } elseif ($el instanceof FormLayoutElement) {
                // Unbundled FIELD fragments are not block chrome: a section that
                // mixes a whole block with loose fields of OTHER blocks still
                // renders the whole block fields-only (no panel/title/column),
                // so only a WHOLE block of a different block disqualifies.
                if ($el->type === 'field') continue;
                if ($el->ref_id !== $blockId) return false;
            }
        }
        return true;
    }

    /**
     * The data block a plain section is an auto-generated HOST of: the sync
     * creates those sections titled with the block text, holding only elements
     * (the block or its unbundled fields) of that same block. Returns null for
     * user structure (a custom/renamed title, mixed blocks) so it keeps its own
     * chrome. Nested sections (subgroup hosts) decide for themselves and never
     * disqualify the parent.
     *
     * @param FormLayoutSection $section The layout section to inspect
     * @param FormConfig $config The full form configuration
     * @return string|null The hosted block id, or null when not an auto host
     */
    private static function sectionHostedBlockId(FormLayoutSection $section, FormConfig $config): ?string {
        if ($section instanceof FormLayoutGroupSection || !empty($section->groupTemplate)) return null;
        $blockId = null;
        foreach ($section->elements as $el) {
            if (!($el instanceof FormLayoutElement)) continue;
            if ($blockId !== null && $el->ref_id !== $blockId) return null;
            $blockId = $el->ref_id;
        }
        if ($blockId === null || !isset($config->data_blocks[$blockId])) return null;
        return $section->title === $config->data_blocks[$blockId]->text ? $blockId : null;
    }

    /**
     * Helper to get CSS Grid layout classes based on the field configuration.
     * @param FormDataBlockField $field The field to check for layout classes
     * @return string A string of CSS classes to apply to the field's container
     */
    private function getFieldLayoutClasses(FormDataBlockField $field): string {
        $classes = '';
        if (!empty($field->start_new_row)) {
            $classes .= ' awf-field-break-row';
        }
        if (!empty($field->full_width)) {
            $classes .= ' awf-field-full-width';
        }
        return $classes;
    }

    /** Cache of module field_defs used by getDynamicEnumParentFieldName */
    private static $dynamicEnumVardefsCache = [];

    /**
     * Gets the name of the parent field (parentenum) of a dynamicenum
     * field, resolved from the real module vardefs. The rendered form uses it to
     * filter the child options with the same rule as SuiteCRM EditViews.
     * @param FormDataBlockField $field The form field
     * @return string The parent field name ('' when not applicable)
     */
    private function getDynamicEnumParentFieldName(FormDataBlockField $field): string {
        if ($field->type !== 'dynamicenum' || empty($field->data_block->module)) {
            return '';
        }
        $moduleName = $field->data_block->module;
        if (!array_key_exists($moduleName, self::$dynamicEnumVardefsCache)) {
            try {
                $bean = BeanFactory::newBean($moduleName);
                self::$dynamicEnumVardefsCache[$moduleName] = $bean ? $bean->field_defs : [];
            } catch (\Throwable $e) {
                $GLOBALS['log']->warn(__METHOD__ . ": Error loading vardefs for '{$moduleName}': " . $e->getMessage());
                self::$dynamicEnumVardefsCache[$moduleName] = [];
            }
        }
        $def = self::$dynamicEnumVardefsCache[$moduleName][$field->name] ?? null;
        if (!$def || ($def['type'] ?? '') !== 'dynamicenum') {
            return '';
        }
        return $def['parentenum'] ?? '';
    }

    /**
     * Builds the data attribute that links a dynamicenum field with
     * its parent field, so the form JS can filter its options at runtime.
     * @param FormDataBlockField $field The form field
     * @return string The attribute ('' when the field is not a dynamicenum with parent)
     */
    private function getDynamicEnumParentAttr(FormDataBlockField $field): string {
        $parentField = $this->getDynamicEnumParentFieldName($field);
        if ($parentField === '') {
            return '';
        }
        return " data-awf-de-parent='" . htmlspecialchars($parentField, ENT_QUOTES, 'UTF-8') . "'";
    }

    /**
     * Returns structural metadata used by client-side condition resolution.
     * The logical field key never contains instance indexes; loop indexes are
     * bound separately to the real Alpine variables for this control.
     */
    private function getFieldScopeAttributes(FormDataBlockField $field, ?string $instanceIndexVar, array $outerIndexVars): string {
        $fieldKey = htmlspecialchars($field->getKey(), ENT_QUOTES, 'UTF-8');
        if ($instanceIndexVar === null) {
            return " data-awf-field-key='{$fieldKey}' data-awf-loop-depth='0' data-awf-loop-indexes='[]'";
        }

        $allVars = array_merge($outerIndexVars, [$instanceIndexVar]);
        $indexesExpr = implode(', ', $allVars);
        $depth = count($allVars);
        return " data-awf-field-key='{$fieldKey}' data-awf-loop-depth='{$depth}' :data-awf-loop-indexes=\"JSON.stringify([{$indexesExpr}])\"";
    }

    /**
     * Internal field renderer that supports both scalar and instance-aware rendering.
     * Instance-aware fields receive every enclosing loop variable in $outerIndexVars
     * and build nested POST names: Block[outer]...[inner][field] at any depth.
     * @param FormDataBlockField $field The field to render
     * @param FormTheme $theme The form theme
     * @param ?string $instanceIndexVar The Alpine variable for the innermost instance index, or null for scalar fields
     * @param array $outerIndexVars Alpine variables of the enclosing group loops, outer to inner
     * @return string The generated HTML
     */
    private function renderField(FormDataBlockField $field, FormTheme $theme, ?string $instanceIndexVar = null, array $outerIndexVars = []): string {
        // Instance-aware field rendering for group loops
        $isInstance = $instanceIndexVar !== null;
        $scopeAttributes = $this->getFieldScopeAttributes($field, $instanceIndexVar, $outerIndexVars);
        $inputName = $isInstance ? $field->getKeyForInstance(0) : $field->getKey();
        $namePrefix = $field->type_field === DataBlockFieldType::UNLINKED ? '_detached.' : '';

        // Default attributes for scalar fields
        $inputNameTemplate = $inputName;
        $nameAttr = "name='{$inputName}'";
        $idExpr = "id='f_{$inputName}'";
        $forExpr = "for='f_{$inputName}'";
        $inputKeyExpr = '';
        $indexChain = '';

        if ($isInstance) {
            $allVars = array_merge($outerIndexVars, [$instanceIndexVar]);
            $indexPart = '';
            foreach ($allVars as $var) {
                $indexPart .= "[' + {$var} + ']";
            }
            $inputNameTemplate = $namePrefix . $field->data_block->name . $indexPart . "[" . $field->name . "]";
            $nameAttr = ":name=\"'{$inputNameTemplate}'\"";

            // Clean JavaScript expression for dynamic IDs without fragmenting quotes
            $indexChain = implode(" + '_' + ", $allVars);
            $inputKeyExpr = "'{$namePrefix}{$field->data_block->name}_' + {$indexChain} + '_{$field->name}'";
            $idExpr = ":id=\"'f_' + {$inputKeyExpr}\"";
            $forExpr = ":for=\"'f_' + {$inputKeyExpr}\"";
        }

        // Render hidden fields differently: only input without label or wrapper
        if ($field->type_in_form === 'hidden') {
            $val = htmlspecialchars($field->value ?? '', ENT_QUOTES, 'UTF-8');
            return "<input type='hidden' {$nameAttr} {$idExpr} {$scopeAttributes} value='{$val}'>" . $this->newLine();
        }

        $label = htmlspecialchars($field->label);
        $requiredAttr = $field->required_in_form ? 'required' : '';
        $asterisk = $field->required_in_form ? "<span class='awf-required' aria-hidden='true'>*</span>" : '';

        $validationsAttr = " @blur='validateInput(\$el)' @input='resetError(\$el)'";
        if (!empty($field->validations)) {
            $rules = [];
            foreach ($field->validations as $val) {
                $rules[] = [
                    'name' => $val->name,
                    'validator' => $val->validator,
                    'message' => $val->message,
                    'params' => $val->params,
                    'conditions' => $val->conditions ?? [],
                ];
            }
            if (!empty($rules)) {
                $jsonRules = htmlspecialchars(json_encode($rules), ENT_QUOTES, 'UTF-8');
                $validationsAttr .= " data-awf-validations='{$jsonRules}'";
            }
        }

        // Help text and dynamic ARIA binding setup
        $description = "";
        $parsedDesc = "";
        $ariaDescribedBy = "";

        if ($isInstance) {
            $helpIdExpr = "'help_' + {$inputKeyExpr}";
            $helpIdAttr = ":id=\"{$helpIdExpr}\"";
            if ($field->description != '') {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = ":aria-describedby=\"{$helpIdExpr}\"";
            }
            $description = "<div {$helpIdAttr} class='form-text awf-help-text'>{$parsedDesc}</div>";
        } else {
            $helpId = "help_" . preg_replace('/[^a-zA-Z0-9_-]/', '', $inputName);
            if ($field->description != '') {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = "aria-describedby='{$helpId}'";
            }
            $description = "<div id='{$helpId}' class='form-text awf-help-text'>{$parsedDesc}</div>";
        }

        // Get layout classes for the field container (row breaks, full width, etc.)
        $layoutClasses = $this->getFieldLayoutClasses($field);

        // --- SPECIAL CASES (Single Checkbox / Switch) with own representation ---

        // Single Checkbox 
        if ($field->subtype_in_form === 'select_checkbox') {
            $html = "<div class='form-check awf-field {$layoutClasses}'>" .$this->newLine('+');
            {
                $html .= "<input type='checkbox' {$nameAttr} class='form-check-input' value='1' {$idExpr} {$scopeAttributes} {$ariaDescribedBy} {$requiredAttr} {$validationsAttr} >" .$this->newLine();
                $html .= "<label class='form-check-label' {$forExpr}>" . $this->newLine('+');
                {
                    $html .= $label . $this->newLine();
                    if ($asterisk !== '') {
                        $html .= $asterisk . $this->newLine();
                    }
                }
                $html .= "</label>" . $this->newLine('-');
                $html .= $description .$this->newLine();
            }
            $html .= "</div>" .$this->newLine('-');
            return $html;
        }
        // Single Switch
        if ($field->subtype_in_form === 'select_switch') {
            $html = "<div class='form-check form-switch awf-field {$layoutClasses}'>" .$this->newLine('+');
            {
                $html .= "<input type='checkbox' role='switch' {$nameAttr} class='form-check-input' value='1' {$idExpr} {$scopeAttributes} {$ariaDescribedBy} {$requiredAttr} {$validationsAttr}>" .$this->newLine();
                $html .= "<label class='form-check-label' {$forExpr}>" . $this->newLine('+');
                {
                    $html .= $label . $this->newLine();
                    if ($asterisk !== '') {
                        $html .= $asterisk . $this->newLine();
                    }
                }
                $html .= "</label>" . $this->newLine('-');
                $html .= $description .$this->newLine();
            }
            $html .= "</div>" .$this->newLine('-');
            return $html;
        }

        // --- SPECIAL CASES (ratings) ---

        if ($field->type_in_form === 'rating') {
            return $this->generateRatingField($field, $instanceIndexVar, $outerIndexVars) .$this->newLine();
        }

        // --- SPECIAL CASES (File Upload - Compact Bootstrap 5 File Input) ---

        if ($field->type_in_form === 'file') {
            $fileKeyExpr = null;
            $fileIdExpr = null;
            if ($isInstance) {
                $filePrefix = str_replace('.', '_', $namePrefix);
                $fileKeyExpr = "'{$filePrefix}{$field->data_block->name}_' + {$indexChain} + '_{$field->name}'";
                $fileIdExpr = $inputKeyExpr;
            }
            return $this->generateFileField($field, $theme, $fileKeyExpr, $fileIdExpr, $layoutClasses, $scopeAttributes) .$this->newLine();
        }

        // --- COMMON CASES ---

        $userPlaceholder = htmlspecialchars($field->placeholder ?? '');
        $isFloating = $theme->floating_labels && 
                      $field->subtype_in_form !== 'select_checkbox_list' && 
                      $field->subtype_in_form !== 'select_radio' &&
                      $field->subtype_in_form !== 'select_multiple';

        $placeholder = $isFloating && $userPlaceholder === '' ? '...' : $userPlaceholder;

        $wrapperClass = $isFloating ? 'form-floating awf-field' : 'awf-field';
        $html = "<div class='{$wrapperClass} {$layoutClasses}'>" .$this->newLine('+');
        {
            $controlHtml = "";

            // Text Areas
            if ($field->type_in_form == 'textarea') {
                $controlHtml .= "<textarea {$validationsAttr} {$nameAttr} class='form-control' {$idExpr} {$scopeAttributes} ".
                                "placeholder='{$placeholder}' style='height: 100px' {$ariaDescribedBy} {$requiredAttr}></textarea>" .$this->newLine();

            // Selects & Lists
            } else if ($field->type_in_form == 'select') {
                // Radio & Checkbox lists
                if ($field->subtype_in_form === 'select_radio' || $field->subtype_in_form === 'select_checkbox_list') {
                    $inputType = ($field->subtype_in_form === 'select_radio') ? 'radio' : 'checkbox';
                    $isMulti = ($inputType === 'checkbox');
                    $finalName = $inputName . ($isMulti ? '[]' : ''); // If multiple, name is array (ex: names[])
                    $finalNameTemplate = $isInstance ? $inputNameTemplate . ($isMulti ? '[]' : '') : $finalName;
                    $optNameAttr = $isInstance ? ":name=\"'{$finalNameTemplate}'\"" : "name='{$finalName}'";

                    $groupRequired = ($field->required_in_form && $isMulti) ? 'true' : 'false';
                    $requiredMessage = ($field->required_in_form && $isMulti) ? htmlspecialchars(translate('LBL_ERROR_REQUIRED_FIELD', 'stic_AWF_Responses'), ENT_QUOTES, 'UTF-8') : '';

                    $deParentAttr = $this->getDynamicEnumParentAttr($field);

                    $controlHtml .= "<div class='awf-option-group pt-1' data-required='{$groupRequired}' data-required-message='{$requiredMessage}'{$deParentAttr}>" .$this->newLine('+');
                    {
                        foreach ($field->value_options as $opt) {
                            if ($opt->is_visible) {
                                $val = htmlspecialchars($opt->value);
                                $txt = htmlspecialchars($opt->text);
                                $optValSuffix = '_' . preg_replace('/[^a-zA-Z0-9]/', '', $val);
                                $optId = "f_{$inputName}" . $optValSuffix; 
                                $optIdExpr = $isInstance ? ":id=\"'f_' + {$inputKeyExpr} + '{$optValSuffix}'\"" : "id='{$optId}'";
                                $optForExpr = $isInstance ? ":for=\"'f_' + {$inputKeyExpr} + '{$optValSuffix}'\"" : "for='{$optId}'";
                                $req = ($requiredAttr && !$isMulti) ? 'required' : '';

                                $scoreAttr = '';
                                if ($opt->score !== null && $opt->score !== '') {
                                    $scoreAttr = ' data-score="' . htmlspecialchars((string)$opt->score, ENT_QUOTES, 'UTF-8') . '"';
                                }

                                $resetAttr = ($field->required_in_form && $isMulti) ? " @change='resetError(\$el.closest(\".awf-option-group\").nextElementSibling)'" : '';
                                $controlHtml .= "<div class='form-check'>" .$this->newLine('+');
                                {
                                    $controlHtml .= "<input {$validationsAttr}{$resetAttr} type='{$inputType}' {$optNameAttr} {$optIdExpr} {$scopeAttributes} value='{$val}' class='form-check-input' {$req}{$scoreAttr}>" .$this->newLine();
                                    $controlHtml .= "<label class='form-check-label' {$optForExpr}>{$txt}</label>" .$this->newLine();
                                }
                                $controlHtml .= "</div>" .$this->newLine('-');
                            }
                        }
                    }
                    $controlHtml .= "</div>" .$this->newLine('-');
                    if ($field->required_in_form && $isMulti) {
                        $anchorIdAttr = $isInstance ? ":id=\"'f_' + {$inputKeyExpr}\"" : "id='f_{$inputName}'";
                        $controlHtml .= "<div {$anchorIdAttr} class='awf-group-anchor' style='display:none;'></div>" .$this->newLine();
                    }

                } 
                // Select && Select multiple
                else {
                    $isMultipleSelect = ($field->subtype_in_form === 'select_multiple');
                    $finalName = $inputName . ($isMultipleSelect ? '[]' : '');
                    $finalNameTemplate = $isInstance ? $inputNameTemplate . ($isMultipleSelect ? '[]' : '') : $finalName;
                    $selectNameAttr = $isInstance ? ":name=\"'{$finalNameTemplate}'\"" : "name='{$finalName}'";
                    $multipleAttr = $isMultipleSelect ? 'multiple' : '';
                    $deParentAttr = $this->getDynamicEnumParentAttr($field);

                    $controlHtml .= "<select {$validationsAttr} {$selectNameAttr} class='form-select' {$idExpr} {$scopeAttributes} {$multipleAttr} {$ariaDescribedBy} {$requiredAttr} {$deParentAttr}>" . $this->newLine('+');
                    {
                        // Check if a visible empty option already exists in configuration
                        $hasVisibleEmptyOption = false;
                        if (!empty($field->value_options)) {
                            foreach ($field->value_options as $opt) {
                                if (!empty($opt->is_visible) && (string)$opt->value === '') {
                                    $hasVisibleEmptyOption = true;
                                    break;
                                }
                            }
                        }

                        // Inject synthetic empty placeholder only when not multiple and no visible empty option is defined
                        if (!$isMultipleSelect && !$hasVisibleEmptyOption) {
                            $controlHtml .= "<option value='' selected></option>" . $this->newLine();
                        }

                        // Render options
                        $emptyOptionSelected = false;
                        foreach ($field->value_options as $opt) {
                            if (!empty($opt->is_visible)) {
                                $val = htmlspecialchars((string)$opt->value, ENT_QUOTES, 'UTF-8');
                                $txt = htmlspecialchars((string)$opt->text, ENT_QUOTES, 'UTF-8');

                                // Ensure the existing empty option gets selected by default in single selects
                                $selectedAttr = '';
                                if (!$isMultipleSelect && $hasVisibleEmptyOption && !$emptyOptionSelected && (string)$opt->value === '') {
                                    $selectedAttr = ' selected';
                                    $emptyOptionSelected = true;
                                }

                                $scoreAttr = '';
                                if ($opt->score !== null && $opt->score !== '') {
                                    $scoreAttr = ' data-score="' . htmlspecialchars((string)$opt->score, ENT_QUOTES, 'UTF-8') . '"';
                                }

                                $controlHtml .= "<option value='{$val}'{$selectedAttr}{$scoreAttr}>{$txt}</option>" .$this->newLine();
                            }
                        }
                    }
                    $controlHtml .= "</select>" .$this->newLine('-');
                }

            // Standard Inputs
            } else {
                $controlType = 'text';
                $autocomplete = $inputName; //'off';

                switch ($field->subtype_in_form) {
                    case 'text_email': $controlType = 'email'; break;
                    case 'text_tel': $controlType = 'tel'; break;
                    case 'text_url': $controlType = 'url'; break;
                    case 'text_password': $controlType = 'password'; $autocomplete = 'new-password'; break;
                    case 'number': $controlType = 'number'; break;
                    case 'date': $controlType = 'date'; break;
                    case 'date_time': $controlType = 'time'; break;
                    case 'date_datetime': $controlType = 'datetime-local'; break;
                }
                $iconClass = $this->getIconClass($field->subtype_in_form);
                $cssClasses = 'form-control ' . ($iconClass ?? '');
                $controlHtml .= "<input {$validationsAttr} type='{$controlType}' {$nameAttr} class='{$cssClasses}' {$idExpr} {$scopeAttributes} ".
                                "placeholder='{$placeholder}' autocomplete='{$autocomplete}' {$ariaDescribedBy} {$requiredAttr}>" .$this->newLine();
            }

            if ($isFloating) {
                // Floating order: Input, Label
                $html .= $controlHtml .$this->newLine();
                $html .= "<label {$forExpr}>" . $this->newLine('+'); 
                {
                    $html .= $label . $this->newLine();
                    if ($asterisk !== '') {
                        $html .= $asterisk . $this->newLine();
                    }
                }
                $html .= "</label>" . $this->newLine('-');
        
            } else {
                // Default order: Label, Input
                $html .= "<label {$forExpr} class='form-label'>" . $this->newLine('+');
                {
                    $html .= $label . $this->newLine();
                    if ($asterisk !== '') {
                        $html .= $asterisk . $this->newLine();
                    }
                }
                $html .= "</label>" . $this->newLine('-');
                $html .= $controlHtml .$this->newLine();
            }
            $html .= $description .$this->newLine();
        }
        $html .= "</div>" .$this->newLine('-');

        return $html;
    }

    /**
     * Renders a customized native Bootstrap 5 file input wrapped in an illusion text-group.
     * Guarantees left-aligned actions, disabled secondary modifiers, and shared SVG extraction.
     *
     * @param FormDataBlockField $field
     * @param FormTheme $theme
     * @param ?string $instanceKeyTemplate Alpine expression for group instances name, null for scalar fields
     * @param ?string $instanceIdTemplate Alpine expression for group instances DOM-id, null for scalar fields
     * @param string $layoutClasses
     * @return string
     */
    private function generateFileField(FormDataBlockField $field, FormTheme $theme, ?string $instanceKeyTemplate = null, ?string $instanceIdTemplate = null, string $layoutClasses = '', string $scopeAttributes = ''): string {
        $inputName = $field->getKey();
        $label = htmlspecialchars($field->label);
        $requiredAttr = $field->required_in_form ? 'required' : '';
        $asterisk = $field->required_in_form ? "<span class='awf-required' aria-hidden='true'>*</span>" : '';
        
        $isInstance = $instanceIdTemplate !== null;

        // Instance-aware attribute builders: dynamic (Alpine) for group instances, static for scalar fields
        $fileIdAttr = $isInstance ? ":id=\"'f_' + {$instanceIdTemplate}\"" : "id='f_{$inputName}'";
        $fileLabelAttr = $isInstance ? ":for=\"'f_' + {$instanceIdTemplate}\"" : "for='f_{$inputName}'";
        $fileNameAttr = $instanceKeyTemplate !== null ? ":name=\"{$instanceKeyTemplate}\"" : "name='{$inputName}'";
        
        $isFloating = !empty($theme->floating_labels);

        // Dynamically extract allowed file extensions for 'accept' attribute
        $acceptAttr = '';
        if (!empty($field->validations)) {
            foreach ($field->validations as $val) {
                if ($val->validator === 'AllowedExtensionsValidatorAction') {
                    $extsParam = $val->params['extensions'] ?? $val->params->extensions ?? '';
                    if (!empty($extsParam)) {
                        $exts = explode(',', $extsParam);
                        // Convert 'pdf, jpg' to '.pdf,.jpg' for the standard 'accept' format
                        $acceptFields = array_map(fn($e) => '.' . trim(strtolower($e)), $exts);
                        $acceptAttr = " accept='" . implode(',', $acceptFields) . "'";
                        break;
                    }
                }
            }
        }

        $validationsAttr = " @input='resetError(\$el)'";
        if (!empty($field->validations)) {
            $rules = [];
            foreach ($field->validations as $val) {
                $rules[] = [
                    'name' => $val->name,
                    'validator' => $val->validator,
                    'message' => $val->message,
                    'params' => $val->params,
                    'conditions' => $val->conditions ?? [],
                ];
            }
            if (!empty($rules)) {
                $jsonRules = htmlspecialchars(json_encode($rules), ENT_QUOTES, 'UTF-8');
                $validationsAttr .= " data-awf-validations='{$jsonRules}'";
            }
        }

        // Help text and dynamic ARIA binding setup
        $description = "";
        $parsedDesc = "";
        $ariaDescribedBy = "";

        if ($isInstance) {
            $helpIdExpr = "'help_' + {$instanceIdTemplate}";
            $helpIdAttr = ":id=\"{$helpIdExpr}\"";
            if ($field->description != '') {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = ":aria-describedby=\"{$helpIdExpr}\"";
            }
            $description = "<div {$helpIdAttr} class='form-text awf-help-text'>{$parsedDesc}</div>";
        } else {
            $helpId = "help_" . preg_replace('/[^a-zA-Z0-9_-]/', '', $inputName);
            if ($field->description != '') {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = "aria-describedby='{$helpId}'";
            }
            $description = "<div id='{$helpId}' class='form-text awf-help-text'>{$parsedDesc}</div>";
        }

        $html = "<div class='awf-field {$layoutClasses}' x-data='awfFileField()'>" .$this->newLine('+');
        {
            if (!$isFloating) {
                $html .= "<label {$fileLabelAttr} class='form-label'>{$label} {$asterisk}</label>" . $this->newLine();
            }

            $html .= "<div class='input-group'>" .$this->newLine('+');
            {
                // Browse Button
                $html .= "<button type='button' class='btn awf-btn-file-browse' @click='\$refs.fileInput.click()'></button>" .$this->newLine();

                if ($isFloating) {
                    $html .= "<div class='form-floating'>" .$this->newLine('+');
                }

                // Reading text input gets the classic '.awf-icon-file-upload' icon on the right
                $userPlaceholder = htmlspecialchars($field->placeholder ?? '');
                $placeholder = $isFloating && $userPlaceholder === '' ? '...' : $userPlaceholder;

                $html .= "<input type='text' class='form-control awf-icon-file-upload' readonly :value='fileName' placeholder='{$placeholder}' " .
                         "style='cursor: pointer;' @click='\$refs.fileInput.click()' {$ariaDescribedBy}>" .$this->newLine();
                
                if ($isFloating) {
                    $html .= "<label {$fileLabelAttr}>{$label} {$asterisk}</label>" . $this->newLine();
                    $html .= "</div>" .$this->newLine('-');
                }

                // Clear button
                $html .= "<button type='button' class='btn awf-btn-file-clear' :disabled='!fileName' @click='if(fileName) clear()'></button>" .$this->newLine();
            }
            $html .= "</div>" .$this->newLine('-');

            // Actual file input
            $html .= "<input type='file' {$fileNameAttr} x-ref='fileInput' {$fileIdAttr} {$scopeAttributes} " .
                     "style='display: none !important;' @change='updateFileInfo()' {$requiredAttr} {$acceptAttr} {$ariaDescribedBy} {$validationsAttr}>" .$this->newLine();

            $html .= $description .$this->newLine();
            $html .= "<div class='invalid-feedback' style='display: none;'></div>" .$this->newLine();
        }
        $html .= "</div>" .$this->newLine('-');

        return $html;
    }

    /**
     * Generates the HTML for the 'rating' field type (rating)
     * Supports different subtypes: stars, emojis, thumbs, and lights, each with its own visual representation and interaction logic.
     * The method uses AlpineJS for interactivity, allowing users to hover and select their rating, with visual feedback.
     * 
     * @param FormDataBlockField $field The rating field to be rendered, containing all necessary information about its label, description, subtype, and validation requirements
     * @param ?string $instanceIndexVar
     * @param array $outerIndexVars
     * @return string The generated HTML for the rating field as a string, including the interactive controls and any associated labels and descriptions
     */
    private function generateRatingField(FormDataBlockField $field, ?string $instanceIndexVar = null, array $outerIndexVars = []): string {
        $isInstance = $instanceIndexVar !== null;
        $scopeAttributes = $this->getFieldScopeAttributes($field, $instanceIndexVar, $outerIndexVars);
        $inputName = $isInstance ? $field->getKeyForInstance(0) : $field->getKey();
        $namePrefix = $field->type_field === DataBlockFieldType::UNLINKED ? '_detached.' : '';

        $name = htmlspecialchars($inputName);
        $inputNameTemplate = $inputName;
        $nameAttr = "name='{$name}'";
        $idExpr = "id='f_{$name}'";
        $forExpr = "for='f_{$name}'";
        $inputKeyExpr = '';

        if ($isInstance) {
            $allVars = array_merge($outerIndexVars, [$instanceIndexVar]);
            $indexPart = '';
            foreach ($allVars as $var) {
                $indexPart .= "[' + {$var} + ']";
            }
            $inputNameTemplate = $namePrefix . $field->data_block->name . $indexPart . "[" . $field->name . "]";
            $nameAttr = ":name=\"'{$inputNameTemplate}'\"";

            $indexChain = implode(" + '_' + ", $allVars);
            $inputKeyExpr = "'{$namePrefix}{$field->data_block->name}_' + {$indexChain} + '_{$field->name}'";
            $idExpr = ":id=\"'f_' + {$inputKeyExpr}\"";
            $forExpr = ":for=\"'f_' + {$inputKeyExpr}\"";
        }

        $label = htmlspecialchars($field->label ?? '');

        // Help text and dynamic ARIA binding setup
        $description = "";
        $parsedDesc = "";
        $ariaDescribedBy = "";

        if ($isInstance) {
            $helpIdExpr = "'help_' + {$inputKeyExpr}";
            $helpIdAttr = ":id=\"{$helpIdExpr}\"";
            if (!empty($field->description)) {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = ":aria-describedby=\"{$helpIdExpr}\"";
            }
            $description = "<div {$helpIdAttr} class='form-text awf-help-text'>{$parsedDesc}</div>";
        } else {
            $helpId = "help_" . preg_replace('/[^a-zA-Z0-9_-]/', '', $inputName);
            if (!empty($field->description)) {
                $parsedDesc = stic_AWFUtils::parseAnchorMarkdown($field->description);
                $ariaDescribedBy = "aria-describedby='{$helpId}'";
            }
            $description = "<div id='{$helpId}' class='form-text awf-help-text'>{$parsedDesc}</div>";
        }

        $subtype = !empty($field->subtype_in_form) ? $field->subtype_in_form : 'rating_stars';
        $isRequired = $field->required_in_form;
        $asterisk = $isRequired ? '<span class="awf-required" aria-hidden="true">*</span>' : '';
        
        $isLight = ($subtype === 'rating_lights');
        $isLightStr = $isLight ? 'true' : 'false';

        // Get layout classes for the field container (row breaks, full width, etc.)
        $layoutClasses = $this->getFieldLayoutClasses($field);
        
        $html = "<div class='awf-field mb-3 {$layoutClasses}' x-data=\"awfRating('{$subtype}', {$isLightStr})\">" . $this->newLine('+');
        {
            // Label
            if ($label) {
                $html .= "<label {$forExpr} class='form-label'>" . $this->newLine('+');
                {
                    $html .= $label . $this->newLine();
                    if ($asterisk !== '') {
                        $html .= $asterisk . $this->newLine();
                    }
                }
                $html .= "</label>" . $this->newLine('-');
            }

            // Phantom input for HTML5 validation
            $errorMsg = translate('LBL_REQUIRED_FIELD_MESSAGE', 'stic_AWF_Forms');
            $requiredAttr = $isRequired ? 'required' : '';
            $html .= "<input type='text' x-ref=\"input\" {$nameAttr} {$idExpr} {$scopeAttributes} :value=\"val\" {$ariaDescribedBy} {$requiredAttr} tabindex='-1'" .
                    "style='opacity:0; width:100%; height:1px; position:absolute; bottom:0; left:0; z-index:-1; pointer-events:none;'" .
                    "oninvalid=\"this.setCustomValidity('{$errorMsg}')\" oninput=\"this.setCustomValidity('')\"> " . $this->newLine();

            // --- CONTROLS ZONE ---
        
            // STARS, EMOJIS, THUMBS, LIGHTS
            if ($subtype === 'rating_stars' || $subtype === 'rating_emoji' || $subtype === 'rating_thumbs' || $subtype === 'rating_lights') {
                $emojis = [];
                $isCumulative = false;
                $isLight = false;

                if ($subtype === 'rating_stars') {
                    $isCumulative = true;
                    $starEmpty = stic_AWFUtils::getRawSvgIcon('star_empty');
                    $starFill  = stic_AWFUtils::getRawSvgIcon('star_fill');
                    for ($i = 1; $i <= 5; $i++) {
                        $emojis[$i] = ['empty' => $starEmpty, 'fill' => $starFill];
                    }
                } elseif ($subtype === 'rating_emoji') {
                    $emojis = [
                        1 => ['empty' => stic_AWFUtils::getRawSvgIcon('emoji_angry_empty'),   'fill' => stic_AWFUtils::getRawSvgIcon('emoji_angry_fill')],
                        2 => ['empty' => stic_AWFUtils::getRawSvgIcon('emoji_frown_empty'),   'fill' => stic_AWFUtils::getRawSvgIcon('emoji_frown_fill')],
                        3 => ['empty' => stic_AWFUtils::getRawSvgIcon('emoji_neutral_empty'), 'fill' => stic_AWFUtils::getRawSvgIcon('emoji_neutral_fill')],
                        4 => ['empty' => stic_AWFUtils::getRawSvgIcon('emoji_smile_empty'),   'fill' => stic_AWFUtils::getRawSvgIcon('emoji_smile_fill')],
                        5 => ['empty' => stic_AWFUtils::getRawSvgIcon('emoji_laugh_empty'),   'fill' => stic_AWFUtils::getRawSvgIcon('emoji_laugh_fill')]
                    ];
                } elseif ($subtype === 'rating_thumbs') {
                    $emojis = [
                        1 => ['empty' => stic_AWFUtils::getRawSvgIcon('thumb_down_empty'), 'fill' => stic_AWFUtils::getRawSvgIcon('thumb_down_fill')],
                        5 => ['empty' => stic_AWFUtils::getRawSvgIcon('thumb_up_empty'),   'fill' => stic_AWFUtils::getRawSvgIcon('thumb_up_fill')]
                    ];
                } elseif ($subtype === 'rating_lights') {
                    $isLight = true;
                    $circle = stic_AWFUtils::getRawSvgIcon('circle_fill');
                    $emojis = [
                        1 => ['empty' => $circle, 'fill' => $circle],
                        3 => ['empty' => $circle, 'fill' => $circle],
                        5 => ['empty' => $circle, 'fill' => $circle]
                    ];
                }

                $html .= "<div class='d-flex flex-wrap gap-3 mt-2 align-items-center'>" . $this->newLine('+');
                {
                    foreach ($emojis as $val => $icons) {
                        $ariaLabel = htmlspecialchars(sprintf(translate('LBL_RATE_ARIA', 'stic_AWF_Forms'), $val));
                        $iconEmpty = $icons['empty'];
                        $iconFill = $icons['fill'];

                        if ($isCumulative) {
                            $alpineStyle = "starContainerStyle($val)";
                            $showFill    = "(hover ? hover : val) >= $val";
                            $showEmpty   = "(hover ? hover : val) < $val";
                        } else {
                            $alpineStyle = "emojiStyle($val)";
                            $showFill    = "(hover > 0 ? hover : val) === $val";
                            $showEmpty   = "(hover > 0 ? hover : val) !== $val";
                        }

                        $html .= "<button type='button' class='btn p-0 text-decoration-none border-0 d-inline-flex align-items-center justify-content-center' ".
                                 "aria-label=\"{$ariaLabel}\" ".
                                 ":style=\"{$alpineStyle}\" @click=\"setVal({$val})\" @mouseover=\"hover=$val\" @mouseleave=\"hover=0\">". $this->newLine('+');
                        {
                            $html .= "<span x-show=\"{$showFill}\">{$iconFill}</span>". $this->newLine();
                            $html .= "<span x-show=\"{$showEmpty}\">{$iconEmpty}</span>". $this->newLine();
                        }
                        $html .= "</button>". $this->newLine('-');
                    }
                }
                $html .= "</div>".$this->newLine('-');
            }
            
            // NPS
            elseif ($subtype === 'rating_nps') {
                $html .= "<div class='d-flex w-100 gap-1 mt-2'>" . $this->newLine('+');
                {
                    for ($i = 0; $i <= 10; $i++) {
                        $ariaLabel = htmlspecialchars(sprintf(translate('LBL_RATE_ARIA', 'stic_AWF_Forms'), $i));
                        $html .= "<button type='button' class='btn btn-sm flex-fill p-0 fw-bold' style='min-width: 0;' aria-label=\"{$ariaLabel}\" ".
                                          ":class=\"npsClass({$i})\" @click=\"setVal({$i})\">{$i}</button>". $this->newLine();
                    }
                }
                $html .= "</div>".$this->newLine('-');
            }

            $html .= $description .$this->newLine();
            
            // Error message
            if ($isRequired) {
                $html .= "<div class='invalid-feedback' x-show=\"!val && \$el.closest('form').classList.contains('was-validated')\" style='display:block'>{$errorMsg}</div>". $this->newLine();
            }
        }
        $html .= "</div>". $this->newLine('-'); 
        return $html;
    }

    private function generateJs(FormConfig $config, string $formId, string $wrapperId = ''): string {
        $js = "";

        // == VALIDATORS ==
        // Get used validators
        $usedValidators = [];
        $hasRating = false;
        $hasFile = false; // Flag to trace active file uploads globally

        foreach ($config->data_blocks as $block) {
            foreach ($block->fields as $field) {
                if ($field->type_in_form === 'rating') {
                    $hasRating = true;
                }
                if ($field->type_in_form === 'file') { // Detect active file upload
                    $hasFile = true;
                }
                if (!empty($field->validations)) {
                    foreach ($field->validations as $val) {
                        $usedValidators[$val->validator] = true;
                    }
                }
            }
        }
        if (!empty($usedValidators)) {
            // Discover all validator actions
            $validatorActions = ActionDiscoveryService::discoverActions([ActionType::VALIDATOR]);

            // Generate JS for used validators only
            $jsValidators = "const AWF_Validators = {\n";
            $hasDefinitions = false;
            foreach ($validatorActions as $action) {
                if ($action instanceof ValidatorActionDefinition && isset($usedValidators[$action->getName()])) {
                    $jsValidators .= "  '{$action->getName()}': " . $action->getValidationJS() . ",\n";
                    $hasDefinitions = true;
                }
            }
            $jsValidators .= "};\n";
            if ($hasDefinitions) {
                $js .= "<script>\n// --- VALIDATORS ---\n{$jsValidators}".$this->newLine()."</script>".$this->newLine();
            }
        }

        // == AWF CLIENT HELPERS (window.AWF) ==
        // Emitted BEFORE the UI actions scripts (so they find window.AWF ready)
        // and before custom_js so it can use AWF.getValue/setValue/onChange.
        $js .= "<script>\n" . $this->getAwfHelperJs($wrapperId, $formId) . $this->newLine() . "</script>" . $this->newLine();

        // == UI ACTIONS ==
        if (isset($config->flows['0'])) {
            // Load Hook and UI actions to check for IFrontendAction
            $possibleActions = ActionDiscoveryService::discoverActions([ActionType::HOOK, ActionType::UI]);
            $actionMap = [];
            foreach ($possibleActions as $a) {
                $actionMap[$a->getName()] = $a;
            }

            foreach ($config->flows['0']->actions as $formAction) {
                if (isset($actionMap[$formAction->name])) {
                    $def = $actionMap[$formAction->name];
                    if ($def instanceof IFrontendAction) {
                        $assets = $def->getFrontendAssets($formAction->parameters, $config, $formId);
                        if (!empty($assets['script'])) {
                            foreach ($assets['script'] as $scriptContent) {
                                $js .= "<script>\n// --- UI ACTIONS ---\n{$scriptContent}".$this->newLine()."</script>".$this->newLine();
                            }
                        }
                    }
                }
            }
        }

        // == ALPINE CORE COMPONENTS ==
        // Mappings of the dynamicenum fields (block, field, parent) used by the client-side parent-child filtering
        $deMappings = [];
        foreach ($config->data_blocks as $block) {
            foreach ($block->fields as $field) {
                if ($field->type_in_form !== 'select') continue; // only editors with options
                $parentField = $this->getDynamicEnumParentFieldName($field);
                if ($parentField === '') continue;
                $deMappings[] = [
                    'block' => $block->name,
                    'field' => $field->name,
                    'parent' => $parentField,
                    'detached' => $field->type_field === DataBlockFieldType::UNLINKED,
                ];
            }
        }
        $deMappingsJson = json_encode($deMappings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $js .= "<script>\n" . str_replace('__AWF_DE_MAPPINGS__', $deMappingsJson, $this->getAlpineComponentsJs($hasRating, $hasFile)).$this->newLine()."</script>" . $this->newLine();

        // == CUSTOM JS ==
        // Add custom JS from layout
        $customJs = $this->decode($config->layout->custom_js);
        if (!empty($customJs)) {
            // Expose THIS form's scoped helper as a local `AWF` inside custom_js,
            // so multiple AWF forms on the same page do not clobber each other.
            $safeFormId = json_encode((string)$formId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            $js .= "<script>\ndocument.addEventListener('DOMContentLoaded', function() {\n"
                 . "var AWF = (window.AWF && window.AWF.for) ? (window.AWF.for({$safeFormId}) || window.AWF) : window.AWF;\n"
                 . "{$customJs}\n});".$this->newLine()."</script>" .$this->newLine();
        }
        return $js;
    }

    /**
     * Declares the reusable Alpine.js global components
     */
    private function getAlpineComponentsJs(bool $hasRating, bool $hasFile): string {
        $js = <<<'JS'
// --- Alpine.js COMPONENTS ---

// --- Dynamic enum (parent-child dropdowns) support ---

// Dynamicenum fields of the form: [{ block, field, parent, detached }]
const AWFDYNAMIC_ENUM_MAPPINGS = __AWF_DE_MAPPINGS__;

const AWFDynamicEnums = {
  ATTR: 'data-awf-de-parent',
  INSTANCE_SELECTOR: '.awf-instance-card',

  // Canonical name ("Block.field" / "_detached.Block.field") of a mapping field
  canonical(mapping, fieldName) {
    return (mapping.detached ? '_detached.' : '') + mapping.block + '.' + fieldName;
  },

  // Hides the options that do not belong to the given parent value and resets
  // the child selection if it is no longer visible
  applyFilter(child, parentValue) {
    if (parentValue === null || parentValue === undefined) return; // no parent control: no filtering
    if (parentValue === true) parentValue = '1';
    if (parentValue === false) parentValue = '';
    const hasParentValue = parentValue !== '';

    if (child.tagName === 'SELECT') {
      let selectionChanged = false;
      Array.from(child.options).forEach(option => {
        const visible = option.value === '' || (hasParentValue && option.value.startsWith(parentValue + '_'));
        option.hidden = !visible;
        if (!visible && option.selected) {
          option.selected = false;
          selectionChanged = true;
        }
      });
      // Propagate to nested dynamicenums (this field may be another one's parent)
      if (selectionChanged) {
        child.dispatchEvent(new Event('change', { bubbles: true }));
      }
    } else if (child.classList.contains('awf-option-group')) {
      child.querySelectorAll(':scope > .form-check').forEach(item => {
        const input = item.querySelector('input');
        const visible = !!input && input.value !== '' && hasParentValue && input.value.startsWith(parentValue + '_');
        item.style.display = visible ? '' : 'none';
        if (!visible && input && input.checked) {
          input.checked = false;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
    }
  },

  // Finds the dynamicenum children of a mapping that live in the SAME scope
  // as the changed parent element (same instance card, or scalar fields)
  childrenInScope(form, mapping, card) {
    const children = [];
    form.querySelectorAll('[' + this.ATTR + ']').forEach(child => {
      if (child.getAttribute(this.ATTR) !== mapping.parent) return;
      const parsed = window.AWF.parseFieldName(child.name);
      if (!parsed) return;
      if (parsed.block !== mapping.block || parsed.detached !== mapping.detached) return;
      const childCard = child.closest(this.INSTANCE_SELECTOR);
      if (card) {
        if (childCard !== card) return;
      } else if (childCard) {
        return; // parent changed at scalar level: skip instance children
      }
      children.push(child);
    });
    return children;
  },

  setup(form) {
    if (!form || form.dataset.awfDeInit) return;
    form.dataset.awfDeInit = 'true';
    const awf = (window.AWF && window.AWF.for) ? window.AWF.for(form) : null;
    if (!awf) {
      console.warn('AWFDynamicEnums: window.AWF helper not available');
      return;
    }

    // One listener per parent field
    AWFDYNAMIC_ENUM_MAPPINGS.forEach(mapping => {
      const parentCanonical = this.canonical(mapping, mapping.parent);
      awf.onChange(parentCanonical, (value, info) => {
        const children = this.childrenInScope(form, mapping, info ? info.card : null);
        children.forEach(child => this.applyFilter(child, value));
      }, { immediate: true });
    });

    // Initial filtering of the fields of group instances
    if (window.MutationObserver) {
      const observer = new MutationObserver((mutations) => {
        setTimeout(() => {
          mutations.forEach(mutation => mutation.addedNodes.forEach(node => {
            if (node.nodeType !== 1) return;
            const cards = (node.matches && node.matches(this.INSTANCE_SELECTOR)) ? [node] : Array.from(node.querySelectorAll(this.INSTANCE_SELECTOR));
            cards.forEach(card => this.filterInstanceWhenReady(awf, card, 0));
          }));
        }, 0);
      });
      observer.observe(form, { childList: true, subtree: true });
    }
  },

  // Applies the filter to the dynamicenum children of a (newly added or not
  // yet initialized) instance card, waiting until Alpine binds their names
  filterInstanceWhenReady(awf, card, attempt) {
    if (!card.isConnected) return;
    const controls = Array.from(card.querySelectorAll('select, input, textarea'));
    const allBound = controls.every(el => !!el.name);
    if (!allBound && attempt < 10) {
      setTimeout(() => this.filterInstanceWhenReady(awf, card, attempt + 1), 0);
      return;
    }
    AWFDYNAMIC_ENUM_MAPPINGS.forEach(mapping => {
      Array.from(card.querySelectorAll('[' + this.ATTR + ']')).forEach(child => {
        if (child.getAttribute(this.ATTR) !== mapping.parent) return;
        const parsed = awf.parseFieldName(child.name);
        if (!parsed || parsed.block !== mapping.block || parsed.detached !== mapping.detached) return;
        const parentValue = awf.getValue(this.canonical(mapping, mapping.parent), { card: card });
        this.applyFilter(child, parentValue);
      });
    });
  },
};

document.addEventListener('alpine:init', () => {

  // Main Component of the Form
  Alpine.data('awfForm', (config) => ({
    isActive: true,
    clientLoadTime: 0,
    message: config.closedFormText,
    submitting: false,
    serverErrors: {},
    
    init() {
      this.clientLoadTime = Date.now();

      if (!config.isPreview && config.checkUrl) {
        fetch(config.checkUrl).then(r => r.json()).then(d => {
          this.isActive = d.active;
          if (d.ts && d.token) {
            const form = this.$refs.form;
            if (form) {
              const tsInput = form.querySelector('[name="awf_submission_ts"]');
              const tokenInput = form.querySelector('[name="awf_submission_token"]');
              if (tsInput) tsInput.value = d.ts;
              if (tokenInput) tokenInput.value = d.token;
            }
          }
        }).catch(e => console.error(e));
      }
      // dynamic enum (parent-child) filtering support
      AWFDynamicEnums.setup(this.$refs.form);
      this.prefillFromUrl();
    },
    
    prefillFromUrl() {
      try {
        const urlParams = new URLSearchParams(window.location.search);
        const ignore = ['entryPoint', 'id', 'module', 'action', 'ajax_validation_only'];
        const disablePrefix = '[disabled]';
        const hiddenPrefix = '[hidden]';

        // Track the panels (cards) we modify to check if they should be hidden entirely
        const affectedPanels = new Set();

        urlParams.forEach((value, key) => {
          if (ignore.includes(key)) return;
          const form = this.$refs.form;
          if (!form) return;

          let isDisabled = false, isHidden = false;
          if (key.startsWith(disablePrefix)) {
            isDisabled = true;
            key = key.substring(disablePrefix.length);
          } else if (key.startsWith(hiddenPrefix)) {
            isHidden = true;
            key = key.substring(hiddenPrefix.length);
          }
         
          const selector = `[name='${key}'], [name$='_${key}'], [name$='.${key}']`;
          const inputs = form.querySelectorAll(selector);
          inputs.forEach(input => {
            // Ignore our own hidden clones
            if (input.dataset.clone === 'true') return;

            // Prevent disabling/hiding a required field without an assigned value
            // (otherwise the form could become impossible to submit)
            let isRequiredField = input.hasAttribute('required');
            if (!isRequiredField) {
              const group = input.closest('.awf-option-group');
              if (group && group.dataset.required === 'true') isRequiredField = true;
            }
            if ((isDisabled || isHidden) && isRequiredField && (value === '' || value == null)) {
              return;
            }

            // Assign value (supporting checkboxes and radios)
            if (input.type === 'checkbox' || input.type === 'radio') {
              if (input.value === value) {
                input.checked = true;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
              }
            } else {
              input.value = value;
              input.dispatchEvent(new Event('input', { bubbles: true }));
              input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            // Apply disabled or hidden modifiers
            if (isDisabled) {
              // Disabled: disable the input and add a hidden clone to ensure value is submitted in POST
              input.disabled = true;
              if (!input.parentNode.querySelector(`input[type="hidden"][name="${input.name}"][data-clone="true"]`)) {
                const hiddenClone = document.createElement('input');
                hiddenClone.type = 'hidden';
                hiddenClone.name = input.name;
                hiddenClone.value = value;
                hiddenClone.dataset.clone = 'true';
                input.parentNode.insertBefore(hiddenClone, input.nextSibling);
              }
            } else if (isHidden) {
              // Hidden: hide the input and its wrapper
              const wrapper = input.closest('.awf-field') || input.closest('.form-group') || input.parentElement;
              if (wrapper) {
                wrapper.style.display = 'none';

                // Track the closest section panel (card)
                const panel = wrapper.closest('.awf-section-panel');
                if (panel) affectedPanels.add(panel);
              }
            }
          });
        });
        // Post-process affected panels to hide empty ones
        affectedPanels.forEach(panel => {
          const allFields = Array.from(panel.querySelectorAll('.awf-field'));
          const allHidden = allFields.every(field => field.style.display === 'none');
          if (allHidden) {
            panel.style.display = 'none';
          }
        });

      } catch (e) { console.warn('AWF Prefill Error:', e); }
    },

    resetError(input) {
      if (!input) return;
      if (typeof input.setCustomValidity === 'function') {
        input.setCustomValidity('');
      }
      input.classList.remove('is-invalid');
      const parent = input.parentElement;
      if (parent) {
        const feedback = parent.querySelector('.invalid-feedback');
        if (feedback) {
          feedback.style.display = 'none';
          feedback.textContent = ''; 
        }
      }
    },

    getFieldScopeIndexes(input) {
      if (!input || !input.dataset) return [];
      try {
        const indexes = JSON.parse(input.dataset.awfLoopIndexes || '[]');
        return Array.isArray(indexes) ? indexes : [];
      } catch (e) {
        return [];
      }
    },

    resolveConditionControls(input, logicalKey) {
      const form = input && typeof input.closest === 'function' ? input.closest('form') : null;
      if (!form) return [];
      const candidates = Array.from(form.querySelectorAll('[data-awf-field-key]'))
        .filter(control => control.dataset.awfFieldKey === logicalKey);
      if (candidates.length === 0) return [];

      const depth = Number(candidates[0].dataset.awfLoopDepth || 0);
      const wanted = this.getFieldScopeIndexes(input).slice(0, depth);
      while (wanted.length < depth) wanted.push(0);

      return candidates.filter(control => {
        if (Number(control.dataset.awfLoopDepth || 0) !== depth) return false;
        const actual = this.getFieldScopeIndexes(control);
        return actual.length === depth
          && wanted.every((value, index) => String(value) === String(actual[index]));
      });
    },

    validateInput(input) {
      this.resetError(input);
      this.serverErrors = {};
      let customErrorMessage = '';
      const form = input.closest('form');
      if (!form) return true;
      if (input.dataset.awfValidations) {
        try {
          const rules = JSON.parse(input.dataset.awfValidations);
          for (const rule of rules) {
            let conditionsMet = true;
              if (rule.conditions && rule.conditions.length > 0) {
                for (const cond of rule.conditions) {
                  if (!cond.field_name) continue;
                  const condControls = this.resolveConditionControls(input, cond.field_name);
                  if (condControls.length === 0) { conditionsMet = false; break; }

                  const condInput = condControls[0];
                  const isMatch = (condInput.value == cond.value);
                  if (cond.operator === 'Equal_To' && !isMatch) { conditionsMet = false; break; }
                  if (cond.operator === 'Not_Equal_To' && isMatch) { conditionsMet = false; break; }
                }
            }
            if (!conditionsMet) continue;

            const validatorFn = AWF_Validators[rule.validator];
            if (validatorFn) {
              let valueToValidate = input.type === 'checkbox' ? input.checked : input.value;
              if (!validatorFn(valueToValidate, rule.params, form)) {
                customErrorMessage = rule.message || 'Validation error';
                input.setCustomValidity(customErrorMessage);
                break; 
              }
            }
          }
        } catch (e) { console.error('Validation error parsing rules', e); }
      }
      if (!input.checkValidity()) {
        input.classList.add('is-invalid');
        const finalMessage = customErrorMessage || input.validationMessage;
        const parent = input.parentElement;
        let feedback = parent.querySelector('.invalid-feedback') || document.createElement('div');
        feedback.className = 'invalid-feedback';
        parent.appendChild(feedback);
        feedback.textContent = finalMessage;
        feedback.style.display = 'block';
        return false;
      }
      return true;
    },

    showServerError(fieldId, message) {
      const input = document.getElementById('f_'+fieldId);
      if (!input) return false;
      input.classList.add('is-invalid');
      const parent = input.parentElement;
      let feedback = parent.querySelector('.invalid-feedback') || document.createElement('div');
      feedback.className = 'invalid-feedback';
      parent.appendChild(feedback);
      feedback.textContent = message;
      feedback.style.display = 'block';
      // If the field lives inside a hidden tab pane, activate that pane first
      // (the awf-tabs container listens for this event), then scroll to it
      // once Alpine has flushed the pane visibility
      const paneEl = input.closest('[data-awf-pane]');
      if (paneEl) {
        paneEl.dispatchEvent(new CustomEvent('awf-show-pane', { bubbles: true, detail: paneEl.dataset.awfPane }));
      }
      // Group instance pane/item (a repeatable/optional group rendered as
      // tabs/accordion): a DISTINCT event so an OUTER group does not react to a
      // nested group's pane — the listener also checks it owns the container.
      const groupPaneEl = input.closest('[data-awf-group-pane]');
      if (groupPaneEl) {
        groupPaneEl.dispatchEvent(new CustomEvent('awf-show-group-pane', { bubbles: true, detail: groupPaneEl.dataset.awfGroupPane }));
      }
      const groupItemEl = input.closest('[data-awf-group-item]');
      if (groupItemEl) {
        groupItemEl.dispatchEvent(new CustomEvent('awf-show-group-item', { bubbles: true, detail: groupItemEl.dataset.awfGroupItem }));
      }
      if (window.Alpine && window.Alpine.nextTick) {
        window.Alpine.nextTick(() => input.scrollIntoView({ behavior: 'smooth', block: 'center' }));
      } else {
        input.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return true;
    },

    // Global fallback for server errors that cannot be attached to a field
    // (e.g. repeatable min/max instance errors, keyed by the block name).
    showGlobalServerErrors(messages) {
      const form = this.$refs.form || document.querySelector('form');
      if (!form || !messages || messages.length === 0) return;
      let box = form.querySelector('.awf-server-errors');
      if (!box) {
        box = document.createElement('div');
        box.className = 'alert alert-danger awf-server-errors';
        box.setAttribute('role', 'alert');
        form.insertBefore(box, form.firstChild);
      }
      box.innerHTML = '';
      messages.forEach(message => {
        const line = document.createElement('div');
        line.textContent = message;
        box.appendChild(line);
      });
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    },

    submitForm(formElement) {
      if (this.submitting) return;
      let formValid = true;
      this.serverErrors = {};

      // Clear the global server-error banner from a previous attempt.
      const existingGlobalBox = formElement.querySelector('.awf-server-errors');
      if (existingGlobalBox) existingGlobalBox.remove();

      // Validate required checkbox/radio groups (no native HTML5 support)
      formElement.querySelectorAll('.awf-option-group[data-required="true"]').forEach(group => {
        const inputs = Array.from(group.querySelectorAll('input[type="checkbox"], input[type="radio"]'));
        const checked = inputs.some(i => i.checked && (i.value || '').trim() !== '');
        if (!checked) {
          formValid = false;
          const anchor = group.nextElementSibling;
          if (anchor && anchor.classList.contains('awf-group-anchor')) {
            anchor.classList.add('is-invalid');
            const parent = anchor.parentElement;
            let feedback = parent.querySelector('.invalid-feedback');
            if (!feedback) {
              feedback = document.createElement('div');
              feedback.className = 'invalid-feedback';
              parent.appendChild(feedback);
            }
            feedback.textContent = group.dataset.requiredMessage || config.requiredFieldMessage;
            feedback.style.display = 'block';
          }
        }
      });

      formElement.querySelectorAll('input, select, textarea').forEach(input => {
        if (input.willValidate && !this.validateInput(input)) formValid = false;
      });

      // Validate required select-multiple: a selection made only of empty values
      // (e.g. the blank option of the source list) is treated as not filled,
      // because native HTML5 validation only counts selected options (issue #1475)
      formElement.querySelectorAll('select[multiple][required]').forEach(select => {
        const selected = Array.from(select.selectedOptions || []);
        if (selected.length > 0 && selected.every(option => (option.value || '').trim() === '')) {
          formValid = false;
          const fieldName = (select.id || '').replace(/^f_/, '');
          if (fieldName) {
            this.showServerError(fieldName, config.requiredFieldMessage);
          }
        }
      });
      if (!formValid) {
        formElement.classList.add('was-validated');
        // Scroll AFTER Alpine flushes the reactive pane/tab visibility changes
        // (the @invalid.capture handlers switch tabs while the fields validate):
        // prefer the FIRST error that is actually visible in the active pane
        const scrollToError = () => {
          const errors = formElement.querySelectorAll('.is-invalid');
          let target = null;
          for (const err of errors) {
            if (err.offsetParent !== null) { target = err; break; }
          }
          target = target ?? errors[errors.length - 1];
          if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.focus({ preventScroll: true });
          }
        };
        if (window.Alpine && window.Alpine.nextTick) {
          window.Alpine.nextTick(scrollToError);
        } else {
          scrollToError();
        }
        return;
      }

      this.submitting = true;
      const timeElapsedMs = Date.now() - this.clientLoadTime;
      const delayMs = timeElapsedMs < 2000 ? (2500 - timeElapsedMs) : 0;

      setTimeout(() => {
        const formData = new FormData(formElement);
        formData.append('ajax_validation_only', '1');
      
        fetch(formElement.action, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' }})
        .then(response => response.json()).then(data => {
          if (data.status === 'success') {
            formElement.submit();
          } else {
            this.submitting = false;
            this.serverErrors = data.errors || {};
            const errorIds = Object.keys(this.serverErrors);
            if (errorIds.length > 0) {
              const unassigned = [];
              errorIds.forEach(id => {
                if (!this.showServerError(id, this.serverErrors[id])) unassigned.push(this.serverErrors[id]);
              });
              // Errors with no owning field (block min/max instances) are shown
              // globally so the form never blocks silently.
              if (unassigned.length > 0) this.showGlobalServerErrors(unassigned);
            } else {
              formElement.submit();
            }
          }
        }).catch(err => {
          console.error('Validation Error', err);
          formElement.submit();
        });
      }, delayMs);
    }
  }));
JS;
        if ($hasRating) {
            $js .= "\n\n" . <<<'JS'
  // Component for Rating Fields
  Alpine.data('awfRating', (subtype, isLight) => ({
    val: null,
    hover: 0,
    subtype: subtype,
    isLight: isLight,
    
    setVal(v) {
      this.val = v;
      this.$nextTick(() => { 
        if (this.$refs.input) {
          this.$refs.input.dispatchEvent(new Event('input', {bubbles:true}));
          this.$refs.input.dispatchEvent(new Event('change', {bubbles:true}));
        }
      });
    },
    npsClass(i) { 
      if(this.val !== i) return 'btn-outline-secondary opacity-75';
      return 'btn-primary border-primary shadow-sm';
    },
    starContainerStyle(i) {
      const baseStyle = 'width: 1.5rem; height: 1.5rem; transform-origin: center center; transition: all 0.2s ease; margin-bottom: 0.5rem;';
      let curr = this.hover > 0 ? this.hover : this.val;
      let active = curr >= i;
      if (active) return baseStyle + ' transform: scale(2.2); color: #ffc107; opacity: 1; z-index: 2;';
      return baseStyle + ' transform: scale(1.2); color: #ccc; opacity: 0.7; z-index: 1;';
    },
    emojiStyle(i) {
      const baseStyle = 'width: 1.5rem; height: 1.5rem; transform-origin: center center; transition: all 0.2s ease; margin-bottom: 0.5rem;';
      let curr = this.hover > 0 ? this.hover : this.val;
      let active = curr === i; 
      let colors = {1: '#dc3545', 2: '#fd7e14', 3: '#ffc107', 4: '#20c997', 5: '#198754'};
      let color = colors[i] || '#6c757d';
      if (active) {
        return baseStyle + ` transform: scale(2.2); color: ${color}; opacity: 1; z-index: 2;`;
      }
      let inactiveColor = this.isLight ? color : '#adb5bd';
      let opacity = this.isLight ? '0.3' : '1';
      return baseStyle + ` transform: scale(1.2); color: ${inactiveColor}; opacity: ${opacity}; z-index: 1;`;
    }
  }));
JS;
        }

        if ($hasFile) { // Inject global minimal handler for File input
            $js .= "\n\n" . <<<'JS'
  // Component for File Upload Fields (Compact bootstrap native layout)
  Alpine.data('awfFileField', () => ({
    fileName: '',
    
    updateFileInfo() {
      const file = this.$refs.fileInput.files[0];
      this.fileName = file ? file.name : '';
      this.$refs.fileInput.dispatchEvent(new Event('input', { bubbles: true }));
    },
    
    clear() {
      this.fileName = '';
      this.$refs.fileInput.value = '';
      this.$refs.fileInput.dispatchEvent(new Event('input', { bubbles: true }));
    }
  }));
JS;
        }

        $js .= "\n});";
        return $js;
    }

    /**
     * Client-side helper exposed as `window.AWF` for custom_js / frontend actions.
     * Resolves fields using strictly canonical internal names across scalar and repeatable blocks.
     */
    private function getAwfHelperJs(string $wrapperId = '', string $formId = ''): string {
        $js = <<<'JS'
// --- AWF CLIENT HELPERS (window.AWF) ---
// Read/write fields and attributes of scalar and repeatable/optional blocks from custom_js.
// Strictly scoped to canonical internal names: 'Block.field' and '_detached.Block.field'.
(function () {
  'use strict';

  var FORM_ID = __AWF_FORM_ID__;
  var WRAPPER_ID = __AWF_WRAPPER_ID__;
  var INSTANCE_SELECTOR = '.awf-instance-card';

  function getWrapper() {
    return WRAPPER_ID ? document.getElementById(WRAPPER_ID) : null;
  }
  function getForm() {
    var wrapper = getWrapper();
    return wrapper ? wrapper.querySelector('form') : null;
  }

  // Fast memoization cache for parsed field names
  var parseCache = Object.create(null);

  // Parse a control name into { detached, block, indexes, field, multi }.
  function parseFieldName(name) {
    if (name == null) return null;
    var n = String(name).trim();
    if (n === '') return null;
    if (n in parseCache) return parseCache[n];

    var multi = false;
    var raw = n;
    if (raw.slice(-2) === '[]') { multi = true; raw = raw.slice(0, -2); }
    var detached = false;
    if (raw.indexOf('_detached.') === 0) { detached = true; raw = raw.slice(10); }

    // Matches indexed group: Block[0][field] or Block[0][1][field]
    var m = raw.match(/^([^\[\].]+)((?:\[\d+\])+)\[(.*)\]$/);
    if (m) {
      return (parseCache[n] = {
        detached: detached,
        block: m[1],
        indexes: (m[2].match(/\d+/g) || []).map(Number),
        field: m[3],
        multi: multi
      });
    }

    var dot = raw.indexOf('.');
    if (dot >= 0) {
      return (parseCache[n] = {
        detached: detached,
        block: raw.slice(0, dot),
        indexes: [],
        field: raw.slice(dot + 1),
        multi: multi
      });
    }

    return (parseCache[n] = null);
  }

  function getMatchSpecificity(parsed, targetName) {
    var t = parseFieldName(targetName);
    if (!parsed || !t) return 0;
    if (!t.block) return 0;
    if (parsed.detached !== t.detached) return 0;
    if (parsed.block !== t.block) return 0;
    if (parsed.field !== t.field) return 0;

    if (t.indexes.length > 0) {
      if (parsed.indexes.length !== t.indexes.length) return 0;
      for (var i = 0; i < t.indexes.length; i++) {
        if (parsed.indexes[i] !== t.indexes[i]) return 0;
      }
    }
    return 2;
  }

  function controls(scope) {
    var root = scope || getForm();
    if (!root) return [];
    var all = Array.prototype.slice.call(root.querySelectorAll('input[name], select[name], textarea[name]'));
    if (scope) {
      return all.filter(function (el) {
        return el.closest(INSTANCE_SELECTOR) === scope;
      });
    }
    return all;
  }

  function matches(parsed, target, options) {
    if (!parsed) return 0;
    var specificity = getMatchSpecificity(parsed, target);
    if (specificity === 0) return 0;

    if (options && options.instanceIndex != null) {
      var idx = parsed.indexes.length ? parsed.indexes[parsed.indexes.length - 1] : null;
      if (String(idx) !== String(options.instanceIndex)) return 0;
    }
    return specificity;
  }

  function resolve(target, options) {
    options = options || {};
    var scope = options.card || options.scope || null;
    if (target && target.nodeType === 1) {
      return {
        elements: [target],
        element: target,
        card: target.closest(INSTANCE_SELECTOR),
        parsed: parseFieldName(target.name)
      };
    }
    if (target && typeof target === 'object' && target.element) {
      return {
        elements: [target.element],
        element: target.element,
        card: target.element.closest(INSTANCE_SELECTOR),
        parsed: parseFieldName(target.element.name)
      };
    }

    var targetStr = String(target || '');
    var elements = controls(scope).filter(function (el) {
      return matches(parseFieldName(el.name), targetStr, options) > 0;
    });

    return {
      elements: elements,
      element: elements[0] || null,
      card: scope || (elements[0] ? elements[0].closest(INSTANCE_SELECTOR) : null),
      parsed: parseFieldName(targetStr)
    };
  }

  function resolveForInfo(target, card, parsedCurrent) {
    if (target && target.nodeType === 1) {
      return resolve(target);
    }

    var t = parseFieldName(target);
    if (!t) return { elements: [], element: null, card: null, parsed: null };

    if (t.indexes.length > 0) {
      return resolve(target, { card: null });
    }

    if (parsedCurrent && t.block === parsedCurrent.block && t.detached === parsedCurrent.detached) {
      if (card) {
        var local = resolve(target, { card: card });
        if (local.elements.length > 0) return local;
        return { elements: [], element: null, card: card, parsed: t };
      }

      var scalarSameBlock = resolve(target, { card: null }).elements.filter(function (el) {
        var p = parseFieldName(el.name);
        return p && p.indexes.length === 0;
      });
      return {
        elements: scalarSameBlock,
        element: scalarSameBlock[0] || null,
        card: null,
        parsed: t
      };
    }

    if (card) {
      var ancestorCard = card.parentElement ? card.parentElement.closest(INSTANCE_SELECTOR) : null;
      while (ancestorCard) {
        var ancestorMatches = controls(ancestorCard).filter(function (el) {
          return matches(parseFieldName(el.name), target) > 0;
        });

        if (ancestorMatches.length > 0) {
          var firstP = parseFieldName(ancestorMatches[0].name);
          var prefixOk = true;
          if (parsedCurrent && firstP && firstP.indexes.length > 0) {
            for (var k = 0; k < firstP.indexes.length; k++) {
              if (firstP.indexes[k] !== parsedCurrent.indexes[k]) {
                prefixOk = false;
                break;
              }
            }
          }
          if (prefixOk) {
            return {
              elements: ancestorMatches,
              element: ancestorMatches[0],
              card: ancestorCard,
              parsed: t
            };
          }
        }
        ancestorCard = ancestorCard.parentElement ? ancestorCard.parentElement.closest(INSTANCE_SELECTOR) : null;
      }
    }

    if (card) {
      var allDescendants = Array.prototype.slice.call(card.querySelectorAll('input[name], select[name], textarea[name]'));
      var matchedInSubtree = allDescendants.filter(function (el) {
        var p = parseFieldName(el.name);
        if (!p || matches(p, target) === 0) return false;
        if (parsedCurrent && parsedCurrent.indexes.length > 0) {
          for (var i = 0; i < parsedCurrent.indexes.length; i++) {
            if (p.indexes[i] !== parsedCurrent.indexes[i]) return false;
          }
        }
        return true;
      });

      if (matchedInSubtree.length > 0) {
        var firstCard = matchedInSubtree[0].closest(INSTANCE_SELECTOR);
        var firstBaseName = matchedInSubtree[0].name.replace(/\[\]$/, '');
        var isAmbiguous = false;
        for (var m = 1; m < matchedInSubtree.length; m++) {
          var curBaseName = matchedInSubtree[m].name.replace(/\[\]$/, '');
          if (curBaseName !== firstBaseName || matchedInSubtree[m].closest(INSTANCE_SELECTOR) !== firstCard) {
            isAmbiguous = true;
            break;
          }
        }
        if (isAmbiguous) {
          console.warn('AWF: Ambiguous resolution for "' + target + '" across multiple nested instances. Specify instance index.');
          return { elements: [], element: null, card: null, parsed: t };
        }
        return {
          elements: matchedInSubtree,
          element: matchedInSubtree[0],
          card: firstCard,
          parsed: t
        };
      }
    }

    var globalRes = resolve(target, { card: null });
    var scalarElements = globalRes.elements.filter(function (el) {
      var p = parseFieldName(el.name);
      return p && p.indexes.length === 0;
    });

    if (scalarElements.length > 0) {
      return {
        elements: scalarElements,
        element: scalarElements[0],
        card: null,
        parsed: t
      };
    }

    return { elements: [], element: null, card: null, parsed: t };
  }

  function containerOf(elements) {
    if (!elements || elements.length === 0) return null;
    return elements[0].closest('.awf-field') || elements[0].closest('.form-check') || elements[0].parentElement;
  }

  function findLabelFor(el) {
    if (!el) return null;
    if (el.id) {
      var wrapper = el.closest('.awf-field') || el.closest('.form-check') || el.parentElement;
      if (wrapper) {
        var labels = wrapper.querySelectorAll('label');
        for (var i = 0; i < labels.length; i++) {
          if (labels[i].htmlFor === el.id) return labels[i];
        }
      }
      try {
        var escapedId = (window.CSS && CSS.escape) ? CSS.escape(el.id) : el.id.replace(/([ #;&,.+*~':"!^$[\]()=>|\/@])/g, '\\$1');
        var docLbl = document.querySelector('label[for="' + escapedId + '"]');
        if (docLbl) return docLbl;
      } catch (e) {}
    }
    return el.closest('.form-check') ? el.closest('.form-check').querySelector('label') : null;
  }

  function labelTextOf(container) {
    if (!container) return '';
    var lbl = container.querySelector('label.form-label') || container.querySelector('label');
    if (!lbl) return '';
    var textNode = Array.prototype.slice.call(lbl.childNodes).filter(function (n) {
      return n.nodeType === 3;
    })[0];
    if (textNode) {
      return textNode.nodeValue.trim();
    }
    var clone = lbl.cloneNode(true);
    var req = clone.querySelector('.awf-required');
    if (req) req.remove();
    return clone.textContent.trim();
  }

  function setLabelTextOn(container, text) {
    if (!container) return false;
    var lbl = container.querySelector('label.form-label') || container.querySelector('label');
    if (!lbl) return false;

    var strVal = (text === null || text === undefined) ? '' : String(text);
    var formatted = strVal.trim() ? strVal.trim() + ' ' : '';

    var textNode = Array.prototype.slice.call(lbl.childNodes).filter(function (n) {
      return n.nodeType === 3;
    })[0];

    if (textNode) {
      textNode.nodeValue = formatted;
    } else {
      lbl.insertBefore(document.createTextNode(formatted), lbl.firstChild);
    }
    return true;
  }

  function valueOf(elements) {
    if (!elements || elements.length === 0) return null;
    var first = elements[0];
    var tag = first.tagName.toLowerCase();
    var type = (first.type || '').toLowerCase();
    var multi = String(first.name).slice(-2) === '[]';

    if (type === 'checkbox') {
      if (multi) {
        return elements.filter(function (el) { return el.checked; }).map(function (el) { return el.value; });
      }
      return Boolean(first.checked);
    }
    if (type === 'radio') {
      var checked = elements.filter(function (el) { return el.checked; })[0];
      return checked ? checked.value : '';
    }
    if (tag === 'select') {
      if (first.multiple) {
        return Array.prototype.slice.call(first.selectedOptions).map(function (o) { return o.value; });
      }
      return first.value;
    }
    return first.value;
  }

  function textOf(elements) {
    if (!elements || elements.length === 0) return '';
    var first = elements[0];
    var tag = first.tagName.toLowerCase();
    var type = (first.type || '').toLowerCase();
    var multi = String(first.name).slice(-2) === '[]';

    if (tag === 'select') {
      if (first.multiple) {
        return Array.prototype.slice.call(first.selectedOptions).map(function (opt) {
          return opt.text.trim();
        });
      }
      var sel = first.selectedOptions[0];
      return sel ? sel.text.trim() : '';
    }

    if (type === 'radio') {
      var checked = elements.filter(function (el) { return el.checked; })[0];
      if (!checked) return '';
      var lbl = findLabelFor(checked);
      return lbl ? lbl.textContent.trim() : checked.value;
    }

    if (type === 'checkbox') {
      if (multi) {
        return elements.filter(function (el) { return el.checked; }).map(function (el) {
          var elLbl = findLabelFor(el);
          return elLbl ? elLbl.textContent.trim() : el.value;
        });
      }
      var singleLbl = findLabelFor(first);
      return singleLbl ? singleLbl.textContent.trim() : (first.checked ? 'true' : 'false');
    }

    return first.value;
  }

  function fire(el) {
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function isTruthyBool(val) {
    if (val === false || val === null || val === undefined || val === 0 || val === '0' || val === 'false' || val === '') {
      return false;
    }
    return true;
  }

  function parseScoreValue(val) {
    if (val === null || val === undefined || val === '') return null;
    var num = parseFloat(val);
    return isNaN(num) ? null : num;
  }

  // Resolves the element matching a raw value among select <option> elements
  // or radio controls: exact internal value first, then case-insensitive
  // visible text (option text or the radio's label text). Returns the matched
  // element or null, so callers can fall back to the raw value. This allows
  // writing into enum/dropdown targets indicating either the internal value or
  // the visible text.
  function matchOptionElement(els, value) {
    var str = (value == null) ? '' : String(value).trim();
    if (str === '') return null;
    var lower = str.toLowerCase();
    for (var i = 0; i < els.length; i++) {
      if (String(els[i].value) === str) return els[i];
    }
    for (var j = 0; j < els.length; j++) {
      var el = els[j];
      var text = '';
      if (el.tagName.toLowerCase() === 'option') {
        text = (el.text || '').trim();
      } else {
        var lbl = findLabelFor(el);
        text = lbl ? (lbl.textContent || '').trim() : '';
      }
      if (text !== '' && text.toLowerCase() === lower) return el;
    }
    return null;
  }

  function setValueOn(elements, value) {
    if (!elements || elements.length === 0) return false;
    var first = elements[0];
    var tag = first.tagName.toLowerCase();
    var type = (first.type || '').toLowerCase();
    var multi = String(first.name).slice(-2) === '[]';

    if (type === 'checkbox') {
      if (multi) {
        var arr = Array.isArray(value) ? value.map(String) : [String(value)];
        elements.forEach(function (el) { el.checked = arr.indexOf(String(el.value)) !== -1; });
        fire(first);
      } else {
        var boolVal = isTruthyBool(value);
        elements.forEach(function (el) {
          el.checked = boolVal;
          fire(el);
        });
      }
      return true;
    }
    if (type === 'radio') {
      // Internal value first; when it does not match any radio, the visible
      // label text is matched (case-insensitive)
      var match = matchOptionElement(elements, value);
      var v = match ? String(match.value) : ((value == null) ? '' : String(value));
      var fired = false;
      elements.forEach(function (el) {
        el.checked = (String(el.value) === v);
        if (el.checked && !fired) { fire(el); fired = true; }
      });
      if (!fired) fire(first);
      return true;
    }
    if (tag === 'select') {
      if (first.multiple) {
        var values = Array.isArray(value) ? value : [value];
        var resolved = values.map(function (v) {
          var opt = matchOptionElement(first.options, v);
          return opt ? String(opt.value) : (v == null ? '' : String(v));
        });
        Array.prototype.slice.call(first.options).forEach(function (o) {
          o.selected = resolved.indexOf(String(o.value)) !== -1;
        });
      } else {
        var opt = matchOptionElement(first.options, value);
        first.value = opt ? String(opt.value) : (value == null ? '' : String(value));
      }
      fire(first);
      return true;
    }

    elements.forEach(function (el) {
      el.value = value == null ? '' : String(value);
      fire(el);
    });
    return true;
  }

  function getAttributeOn(elements, attr) {
    if (!elements || elements.length === 0 || !attr) return null;
    var first = elements[0];
    var attrLower = String(attr).toLowerCase();

    if (attrLower === 'disabled' || attrLower === 'readonly') {
      // 'readonly' reports the effective lock (select/radio/checkbox cannot
      // carry the native attribute but can be locked through setReadonly)
      if (attrLower === 'readonly' && first.dataset && first.dataset.awfReadonly === '1') {
        return true;
      }
      return Boolean(first[attrLower] !== undefined ? first[attrLower] : first.hasAttribute(attrLower));
    }
    if (attrLower === 'required') {
      if (first.getAttribute('aria-required') === 'true') {
        return true;
      }
      return Boolean(first.required || first.hasAttribute('required'));
    }
    if (attrLower === 'checked' && (first.type === 'checkbox' || first.type === 'radio')) {
      return Boolean(first.checked);
    }
    if (attrLower === 'value') {
      return valueOf(elements);
    }

    // Special resolution for data-score / score
    if (attrLower === 'data-score' || attrLower === 'score') {
      if (first.tagName.toLowerCase() === 'select') {
        if (first.multiple) {
          return Array.prototype.slice.call(first.selectedOptions).map(function (opt) {
            return parseScoreValue(opt.getAttribute('data-score') || opt.getAttribute('score'));
          });
        }
        var selOpt = first.selectedOptions[0];
        if (!selOpt) return null;
        return parseScoreValue(selOpt.getAttribute('data-score') || selOpt.getAttribute('score'));
      }

      if (first.type === 'radio') {
        var checkedRadio = elements.filter(function (el) { return el.checked; })[0];
        if (!checkedRadio) return null;
        return parseScoreValue(checkedRadio.getAttribute('data-score') || checkedRadio.getAttribute('score'));
      }

      if (first.type === 'checkbox' && String(first.name).slice(-2) === '[]') {
        return elements.filter(function (el) { return el.checked; }).map(function (el) {
          return parseScoreValue(el.getAttribute('data-score') || el.getAttribute('score'));
        });
      }

      return parseScoreValue(first.getAttribute('data-score') || first.getAttribute('score'));
    }

    return first.getAttribute(attr);
  }

  function setAttributeOn(elements, attr, value) {
    if (!elements || elements.length === 0 || !attr) return false;
    var first = elements[0];
    var attrLower = String(attr).toLowerCase();
    var multi = String(first.name).slice(-2) === '[]';

    if (attrLower === 'value') {
      return setValueOn(elements, value);
    }

    if (attrLower === 'data-score' || attrLower === 'score') {
      var validatedScore = parseScoreValue(value);
      var scoreStr = validatedScore !== null ? String(validatedScore) : null;

      var setScoreAttr = function(targetEl) {
        if (scoreStr !== null) {
          targetEl.setAttribute('data-score', scoreStr);
        } else {
          targetEl.removeAttribute('data-score');
        }
        targetEl.removeAttribute('score');
      };

      if (first.tagName.toLowerCase() === 'select') {
        var optsToUpdate = first.multiple ? Array.prototype.slice.call(first.selectedOptions) : [first.selectedOptions[0]];
        optsToUpdate.forEach(function(opt) { if (opt) setScoreAttr(opt); });
        return true;
      }

      if (first.type === 'radio') {
        var activeRadio = elements.filter(function(el) { return el.checked; })[0];
        if (activeRadio) setScoreAttr(activeRadio);
        return true;
      }

      if (first.type === 'checkbox' && multi) {
        elements.filter(function(el) { return el.checked; }).forEach(function(chk) { setScoreAttr(chk); });
        return true;
      }

      elements.forEach(function(el) { setScoreAttr(el); });
      return true;
    }

    var isBoolAttr = (attrLower === 'disabled' || attrLower === 'readonly' || attrLower === 'required');
    var isTruthy = isTruthyBool(value);

    if (attrLower === 'checked') {
      if (first.type === 'radio') {
        elements.forEach(function (el) {
          var shouldCheck = isTruthy && (value === true ? el === first : String(el.value) === String(value));
          el.checked = shouldCheck;
          if (shouldCheck) el.setAttribute('checked', 'checked');
          else el.removeAttribute('checked');
          fire(el);
        });
        return true;
      }
      elements.forEach(function (el) {
        el.checked = isTruthy;
        if (isTruthy) {
          el.setAttribute('checked', 'checked');
        } else {
          el.removeAttribute('checked');
        }
        fire(el);
      });
      return true;
    }

    if (attrLower === 'required' && multi && first.type === 'checkbox') {
      if (isTruthy) {
        first.setAttribute('aria-required', 'true');
        updateAsterisk(first, true);
      } else {
        first.removeAttribute('aria-required');
        updateAsterisk(first, false);
      }
      return true;
    }

    var forbiddenProps = ['id', 'name', 'type', 'form', 'tagname'];

    elements.forEach(function (el) {
      if (isBoolAttr) {
        if (isTruthy) {
          el.setAttribute(attrLower, attrLower);
          if (attrLower in el) el[attrLower] = true;
          if (attrLower === 'required') {
            el.setAttribute('aria-required', 'true');
            updateAsterisk(el, true);
          }
        } else {
          el.removeAttribute(attrLower);
          if (attrLower in el) el[attrLower] = false;
          if (attrLower === 'required') {
            el.removeAttribute('aria-required');
            updateAsterisk(el, false);
          }
        }
      } else {
        if (value === null || value === undefined) {
          el.removeAttribute(attr);
        } else {
          el.setAttribute(attr, String(value));
          if (attrLower in el && typeof el[attrLower] !== 'function' && forbiddenProps.indexOf(attrLower) === -1) {
            try { el[attrLower] = String(value); } catch (e) {}
          }
        }
      }
    });

    return true;
  }

  // ---- Field locking (a "readonly" that also works on select/radio/checkbox) ----
  // 'disabled' is NEVER used: the browser omits disabled controls from the form
  // submission. Text-like controls get the native 'readonly' attribute; select,
  // radio and checkbox ignore it in HTML5, so keyboard changes are blocked with
  // a keydown listener and mouse access with pointer-events, and the control is
  // styled as a calculated field.
  var CALCULATED_STYLE_BG = 'rgba(0, 0, 0, 0.04)';
  var readonlyLocks = [];   // Persistent locks: re-applied to the instance
                            // cards added later (repeatable/optional groups)

  function applyReadonlyState(el, isReadonly) {
    var tag = el.tagName.toLowerCase();
    var type = (el.type || '').toLowerCase();
    var isTextLike = (tag === 'input' && type !== 'checkbox' && type !== 'radio') || tag === 'textarea';

    if (isReadonly) {
      if (el.dataset.awfReadonly === '1') return;   // Idempotent
      el.dataset.awfReadonly = '1';
      if (isTextLike) {
        el.setAttribute('readonly', 'readonly');
      } else {
        var blocker = function (ev) {
          if (ev.key !== 'Tab') ev.preventDefault();
        };
        el.awfReadonlyKeydown = blocker;
        el.addEventListener('keydown', blocker);
      }
    } else {
      if (el.dataset.awfReadonly !== '1') return;
      delete el.dataset.awfReadonly;
      el.removeAttribute('readonly');
      if (el.awfReadonlyKeydown) {
        el.removeEventListener('keydown', el.awfReadonlyKeydown);
        delete el.awfReadonlyKeydown;
      }
    }

    el.tabIndex = isReadonly ? -1 : 0;
    el.style.pointerEvents = isReadonly ? 'none' : '';
    el.style.backgroundColor = (isReadonly && (isTextLike || tag === 'select')) ? CALCULATED_STYLE_BG : '';

    // The associated label can also activate the control on click: block it too
    var lbl = findLabelFor(el);
    if (lbl) lbl.style.pointerEvents = isReadonly ? 'none' : '';

    // Rating fields: the resolved control is a phantom validation input that is
    // already non-interactive, but the visible value buttons live in a .d-flex
    // container and would stay clickable: block the whole container too
    var ratingBox = el.closest ? el.closest('[x-data^="awfRating"]') : null;
    if (ratingBox) {
      var buttonsBox = ratingBox.querySelector('.d-flex');
      if (buttonsBox) buttonsBox.style.pointerEvents = isReadonly ? 'none' : '';
    }
  }

  function applyReadonlyLocks(card) {
    readonlyLocks.forEach(function (lock) {
      // resolve() without a card returns the scalar control AND every already
      // rendered instance; with a card, the field's controls inside that card
      var res = resolve(lock.fieldName, { card: card || null });
      res.elements.forEach(function (el) { applyReadonlyState(el, true); });
    });
  }

  // Applies the persistent locks to a card added later, and to any nested
  // instance card rendered inside it
  function applyReadonlyLocksInTree(card) {
    applyReadonlyLocks(card || null);
    if (card && card.querySelectorAll) {
      var subCards = card.querySelectorAll(INSTANCE_SELECTOR);
      for (var i = 0; i < subCards.length; i++) applyReadonlyLocks(subCards[i]);
    }
  }

  // Marks/unmarks a field as read-only for the user. The state is persistent:
  // it is automatically re-applied to the controls of the instance cards added
  // later (repeatable/optional groups), so whole repeatable fields stay locked.
  function setReadonly(fieldName, isReadonly, options) {
    var name = String(fieldName || '');
    if (name === '') return false;

    // Update the persistent registry
    readonlyLocks = readonlyLocks.filter(function (lock) { return lock.fieldName !== name; });
    if (isReadonly) readonlyLocks.push({ fieldName: name });

    // Apply the state right now to everything already rendered. When
    // unlocking, the resolved elements are explicitly cleaned even though the
    // registry no longer carries the lock
    var res = resolve(name, (options && typeof options === 'object') ? options : {});
    res.elements.forEach(function (el) { applyReadonlyState(el, !!isReadonly); });
    return true;
  }

  function updateAsterisk(el, isRequired) {
    var wrapper = el.closest('.awf-field') || el.closest('.form-check') || el.parentElement;
    if (!wrapper) return;
    var label = wrapper.querySelector('label.form-label') || wrapper.querySelector('label');
    if (!label) return;

    var asterisk = label.querySelector('.awf-required');
    if (isRequired) {
      if (!asterisk) {
        var span = document.createElement('span');
        span.className = 'awf-required ms-1';
        span.setAttribute('aria-hidden', 'true');
        span.textContent = '*';
        label.appendChild(span);
      }
    } else if (asterisk) {
      asterisk.remove();
    }
  }

  function helpTextOf(container) {
    if (!container) return '';
    var helpEl = container.querySelector('.awf-help-text');
    return helpEl ? helpEl.textContent.trim() : '';
  }

  function setHelpTextOn(container, text) {
    if (!container) return false;
    var helpEl = container.querySelector('.awf-help-text');
    var strVal = (text === null || text === undefined) ? '' : String(text);

    // Fallback: if container doesn't have .awf-help-text (e.g. legacy/custom templates), create it
    if (!helpEl) {
      helpEl = document.createElement('div');
      helpEl.className = 'form-text awf-help-text';
      container.appendChild(helpEl);
    }

    helpEl.textContent = strVal;
    return true;
  }

  // --- Section title (getSectionTitle / setSectionTitle) -----------------
  // Locates the VISIBLE title element of the section that renders a field.
  // The title "lives" in a different place per representation: section header
  // (card/panel), layout tab label, layout accordion header, or group
  // instance chrome (stacked card header, tab button, accordion header).
  // Returns null when the field's section renders no title (chrome-less).

  function sectionTitleElOf(elements) {
    var field = containerOf(elements);
    if (!field || !field.closest) return null;

    // Repeatable/optional groups: per-instance chrome
    var inst = field.closest('.awf-instance-card');
    if (inst) {
      if (inst.dataset.awfGroupPane !== undefined && inst.dataset.awfGroupPane !== '') {
        // Group tabs: the title is the tab button, outside the pane
        var gWrap = inst.closest('.awf-group-container');
        var gNav = gWrap ? gWrap.querySelector('.nav-tabs') : null;
        return gNav ? (gNav.querySelectorAll('.nav-link')[Number(inst.dataset.awfGroupPane)] || null) : null;
      }
      var gItem = inst.closest('.awf-accordion-item');
      if (gItem) return gItem.querySelector('.awf-accordion-title');
      // Stacked instance cards: header inside the instance card itself
      var own = inst.querySelector('.awf-section-title-wrapper > :not(.awf-section-subtitle), .card-header .fw-bold');
      if (own) return own;
      // Suppressed instance chrome (single-block optional groups): the visible
      // title is the ancestor group section's static header — climb to it
      var outer = inst.parentElement ? inst.parentElement.closest('.card') : null;
      var depth = 0;
      while (outer && depth < 5) {
        var hdr = outer.querySelector(':scope > .card-header .awf-section-title-wrapper > :not(.awf-section-subtitle), :scope > .awf-section-header-panel .awf-section-title-wrapper > :not(.awf-section-subtitle)');
        if (hdr) return hdr;
        outer = outer.parentElement ? outer.parentElement.closest('.card') : null;
        depth++;
      }
      return null;
    }

    // Layout tabs: the title is the tab label, outside the pane
    var pane = field.closest('[data-awf-pane]');
    if (pane) {
      var wrap = pane.closest('.awf-tabs-container');
      var nav = wrap ? wrap.querySelector('.nav-tabs') : null;
      if (!nav) return null;
      var paneIdx = Array.prototype.indexOf.call(pane.parentElement.children, pane);
      return nav.querySelectorAll('.nav-link')[paneIdx] || null;
    }

    // Layout accordion: the title is the item header, outside the body
    var accItem = field.closest('.awf-accordion-item');
    if (accItem) return accItem.querySelector('.awf-accordion-title');

    // Plain section (card or panel flavor): nearest card owning a header,
    // climbing over chrome-less nested cards
    var sec = field.closest('.card');
    var depth = 0;
    while (sec && depth < 5) {
      var own = sec.querySelector(':scope > .card-header .awf-section-title-wrapper > :not(.awf-section-subtitle), :scope > .awf-section-header-panel .awf-section-title-wrapper > :not(.awf-section-subtitle)');
      if (own) return own;
      sec = sec.parentElement ? sec.parentElement.closest('.card') : null;
      depth++;
    }
    return null;
  }

  function getSectionTitleFrom(elements) {
    var el = sectionTitleElOf(elements);
    return el ? el.textContent.trim() : null;
  }

  // Writes one title element: static titles directly (keeping the original in
  // data-awf-base-title), Alpine-bound titles through the group container's
  // reactive `titleOverrides` state so the override survives re-renders.
  function writeSectionTitleEl(el, text) {
    if (el.hasAttribute('x-text')) {
      var owner = null;
      var idx = null;
      var item = el.closest('.awf-accordion-item');
      if (item && item.dataset.awfGroupItem !== undefined) {
        // Group accordion: header and body share the accordion item
        owner = item.closest('.awf-group-container');
        idx = item.dataset.awfGroupItem;
      } else {
        var inst = el.closest('.awf-instance-card');
        if (inst && inst.dataset.awfInstance !== undefined) {
          // Stacked instance cards: the header lives inside the instance card
          owner = inst.closest('.awf-group-container');
          idx = inst.dataset.awfInstance;
        } else {
          var nav = el.closest('.nav-tabs');
          if (nav) {
            // Group tabs: tab buttons and panes iterate `instances` in parallel
            idx = String(Array.prototype.indexOf.call(nav.querySelectorAll('.nav-link'), el));
            owner = nav.closest('.awf-group-container');
          }
        }
      }
      if (owner === null || idx === null || idx < 0) return false;
      if (!window.Alpine || typeof window.Alpine.$data !== 'function') return false;
      var groupData = window.Alpine.$data(owner);
      if (!groupData || !groupData.titleOverrides) return false;
      groupData.titleOverrides[idx] = text;
      return true;
    }
    // Static titles: `null` restores the original text (cached on first write);
    // any other value is written, keeping the original for later restores
    if (text === null) {
      if (el.dataset.awfBaseTitle !== undefined) el.textContent = el.dataset.awfBaseTitle;
      return true;
    }
    if (el.dataset.awfBaseTitle === undefined) el.dataset.awfBaseTitle = el.textContent.trim();
    el.textContent = text;
    return true;
  }

  function setSectionTitleOn(elements, text) {
    if (!elements || elements.length === 0) return false;
    // Global calls on repeatable blocks resolve EVERY instance (same contract
    // as setValue): each row's title receives the text. Per-instance writes
    // come from scope.setSectionTitle, scoped to the event's card.
    var applied = false;
    var seen = [];
    elements.forEach(function (control) {
      var el = sectionTitleElOf([control]);
      if (!el || seen.indexOf(el) !== -1) return;
      seen.push(el);
      if (writeSectionTitleEl(el, text)) applied = true;
    });
    return applied;
  }

  // --- Optional group control (setGroupOptional / isGroupOptional) -------
  // Only groups flagged `data-awf-optional="1"` (Wizard-defined optional,
  // min_instances = 0) may be toggled programmatically: the server contract
  // for mandatory blocks expects their rows to always be posted.

  function findGroupContainers(groupName, card, options) {
    var name = String(groupName || '').trim();
    if (name === '') return [];
    var search = function (root) {
      if (!root || !root.querySelectorAll) return [];
      // Compare the dataset value directly: no CSS-escaping pitfalls
      var found = Array.prototype.slice.call(root.querySelectorAll('[data-awf-group]'))
        .filter(function (el) { return el.dataset.awfGroup === name; });
      var idx = options && options.instanceIndex;
      if (idx != null) {
        // Optional subgroups render one container per parent row: keep only
        // the copy living inside the requested parent instance
        found = found.filter(function (el) {
          var inst = el.closest('.awf-instance-card');
          return inst && inst.dataset.awfInstance === String(idx);
        });
      }
      return found;
    };
    // Prefer the instance card scope when called from inside an instance
    var local = (card && card.querySelectorAll) ? search(card) : [];
    return local.length > 0 ? local : search(getForm());
  }

  function applyGroupOptionalState(container, isOptional, resetWhenOptional, keepForcedMarker) {
    if (!container || !container.querySelectorAll) return false;
    if (container.dataset.awfOptional !== '1') return false;
    var state = groupState(container);
    if (!state) {
      // Alpine not initialized yet: re-apply once it is
      document.addEventListener('alpine:initialized', function () {
        applyGroupOptionalState(container, isOptional, resetWhenOptional, keepForcedMarker);
      }, { once: true });
      return false;
    }
    var prevActive = !!state.active;
    var switchWrap = container.querySelector('.awf-optional-switch');
    var switchInput = container.querySelector('input[name^="_toggle_"]');

    if (!isOptional) {
      // Force MANDATORY: hide the switch (display:none keeps the input in the
      // POST), check it and make sure at least one instance row is rendered.
      // Setting `active` through x-model mirrors the checked state.
      if (switchWrap) switchWrap.style.display = 'none';
      if (switchInput && !switchInput.checked) switchInput.checked = true;
      state.active = true;
      if (Array.isArray(state.instances) && state.instances.length === 0) {
        state.instances.push({ id: state.nextInstanceId++ });
      }
      container.dataset.awfForcedMandatory = '1';
    } else {
      // Back to OPTIONAL: show the switch again. Rendered rows and the values
      // the user already typed are NEVER touched unless resetWhenOptional.
      if (switchWrap) switchWrap.style.display = '';
      if (resetWhenOptional) {
        state.active = false;
        if (Array.isArray(state.instances)) state.instances = [];
        if (switchInput) switchInput.checked = false;
      }
      // A temporary deactivation (e.g. setGroupVisible hiding the group) keeps
      // the forced-mandatory intent so the group reactivates when shown again
      if (!keepForcedMarker) delete container.dataset.awfForcedMandatory;
    }
    // Broadcast the change (only when the state actually changed)
    var nowActive = !!state.active;
    if (nowActive !== prevActive) notifyGroupChange(container, nowActive);
    return true;
  }

  function setGroupOptional(groupName, isOptional, options) {
    var opts = options || {};
    var containers = findGroupContainers(groupName, opts.card, opts);
    var eligible = containers.filter(function (c) { return c.dataset.awfOptional === '1'; });
    if (eligible.length === 0) {
      console.warn('AWF.setGroupOptional: no Wizard-optional group "' + groupName + '" found' +
        (containers.length > 0 ? ' (the group is not optional: min_instances > 0)' : ''));
      return false;
    }
    var applied = false;
    eligible.forEach(function (c) {
      if (applyGroupOptionalState(c, !!isOptional, !!opts.resetWhenOptional)) applied = true;
    });
    return applied;
  }

  function isGroupOptional(groupName, options) {
    var opts = options || {};
    var containers = findGroupContainers(groupName, opts.card, opts);
    if (containers.length === 0) return false;
    var c = containers[0];
    if (c.dataset.awfOptional !== '1') return false;
    // `data-awf-forced-mandatory="1"` marks a group a rule forced mandatory
    return c.dataset.awfForcedMandatory !== '1';
  }

  // --- Group visibility & group change events ------------------------------
  // setGroupVisible / isGroupVisible / onGroupChange work on ANY group
  // container (data-awf-group), optional or not. Hiding an optional group
  // deactivates it (unless options.preserveState) so nothing residual reaches
  // the POST; hiding a non-optional group disables its inner controls (marked
  // with data-awf-vis-disabled) so hidden required fields cannot block the
  // HTML5 submit. State changes are broadcast to onGroupChange subscribers.

  var groupListeners = [];

  function groupState(container) {
    return (container._x_dataStack && container._x_dataStack[0]) || null;
  }

  function dispatchGroupListener(listener, container, isActive) {
    var opts = listener.options || {};
    var parentCard = container.closest('.awf-instance-card');
    if (opts.instanceIndex != null) {
      var idx = parentCard ? parentCard.dataset.awfInstance : null;
      if (String(idx) !== String(opts.instanceIndex)) return;
    }
    var swInput = container.querySelector('input[name^="_toggle_"]');
    var parentIndexes = (parentCard && parentCard.dataset.awfInstance !== undefined)
      ? [Number(parentCard.dataset.awfInstance)] : [];
    // Same context object onChange delivers: scope.card / scope.instanceIndex
    // point at the PARENT row for nested optional groups
    var scope = buildInfo(swInput || container, parentCard, {
      detached: false, block: container.dataset.awfGroup, field: '', indexes: parentIndexes, multi: false
    });
    try { listener.callback(isActive, scope); } catch (err) { console.error('AWF.onGroupChange callback error', err); }
  }

  function notifyGroupChange(container, isActive) {
    var name = container.dataset.awfGroup;
    if (!name) return;
    // Manual toggles reach the delegated handler twice (input + change):
    // only broadcast actual state transitions
    if (container._awfGroupLastActive === isActive) return;
    container._awfGroupLastActive = isActive;
    groupListeners.slice().forEach(function (listener) {
      if (listener.groupName !== name) return;
      dispatchGroupListener(listener, container, isActive);
    });
  }

  function triggerGroupListenersImmediate(listener) {
    var run = function () {
      findGroupContainers(listener.groupName, listener.options && listener.options.card, listener.options)
        .forEach(function (c) {
          var st = groupState(c);
          if (st) dispatchGroupListener(listener, c, !!st.active);
        });
    };
    // Wait for Alpine when it has not initialized the groups yet
    var form = getForm();
    var first = form ? form.querySelector('[data-awf-group]') : null;
    if (!first || !groupState(first)) {
      document.addEventListener('alpine:initialized', run, { once: true });
      return;
    }
    run();
  }

  function applyGroupVisibility(container, makeVisible, options) {
    if (!container || !container.querySelectorAll) return false;
    var opts = options || {};
    var state = groupState(container);
    var needsState = container.dataset.awfOptional === '1' || container.dataset.awfForcedMandatory === '1';
    if (!state && needsState) {
      // Alpine not initialized yet: re-apply once it is
      document.addEventListener('alpine:initialized', function () {
        applyGroupVisibility(container, makeVisible, opts);
      }, { once: true });
      return false;
    }

    if (makeVisible) {
      container.dataset.awfHidden = '0';
      container.style.display = '';
      // Re-enable ONLY the controls this API disabled when hiding
      var reenable = container.querySelectorAll('[data-awf-vis-disabled]');
      for (var i = 0; i < reenable.length; i++) {
        reenable[i].disabled = false;
        delete reenable[i].dataset.awfVisDisabled;
      }
      // A group a rule forced mandatory becomes active again
      if (container.dataset.awfForcedMandatory === '1' && state && !state.active) {
        applyGroupOptionalState(container, false);
      }
      return true;
    }

    container.dataset.awfHidden = '1';
    container.style.display = 'none';
    if (container.dataset.awfOptional === '1') {
      // Deactivate so nothing residual reaches the POST (unless preserved).
      // keepForcedMarker: hiding must not drop the forced-mandatory intent,
      // so the group reactivates automatically when shown again
      if (!opts.preserveState) applyGroupOptionalState(container, true, true, true);
    } else {
      // Non-optional group: disable its controls (keeping a marker so only
      // these are re-enabled later; pre-existing disabled ones are untouched)
      var controls = container.querySelectorAll('input, select, textarea');
      for (var j = 0; j < controls.length; j++) {
        var ctl = controls[j];
        if (!ctl.disabled) { ctl.disabled = true; ctl.dataset.awfVisDisabled = '1'; }
      }
    }
    return true;
  }

  function setGroupVisible(groupName, isVisible, options) {
    var opts = options || {};
    var containers = findGroupContainers(groupName, opts.card, opts);
    if (containers.length === 0) {
      console.warn('AWF.setGroupVisible: no group "' + groupName + '" found');
      return false;
    }
    var applied = false;
    containers.forEach(function (c) {
      if (applyGroupVisibility(c, !!isVisible, opts)) applied = true;
    });
    return applied;
  }

  function isGroupVisible(groupName, options) {
    var opts = options || {};
    var containers = findGroupContainers(groupName, opts.card, opts);
    if (containers.length === 0) return null;
    var c = containers[0];
    return c.dataset.awfHidden !== '1' && c.style.display !== 'none';
  }

  function isGroupActive(groupName, options) {
    var opts = options || {};
    var containers = findGroupContainers(groupName, opts.card, opts);
    if (containers.length === 0) return null;
    var c = containers[0];
    var state = groupState(c);
    if (state) return !!state.active;
    // Pre-Alpine fallback: the switch mirrors the initial activation state
    var sw = c.querySelector('input[name^="_toggle_"]');
    if (sw) return !!sw.checked;
    // Groups without a switch are mandatory: always active
    return true;
  }

  function onGroupChange(groupName, callback, options) {
    if (typeof callback !== 'function') return function () {};
    var opts = options || {};
    var listener = { groupName: String(groupName || '').trim(), callback: callback, options: opts };
    groupListeners.push(listener);
    if (opts.immediate) triggerGroupListenersImmediate(listener);
    return function off() {
      var i = groupListeners.indexOf(listener);
      if (i >= 0) groupListeners.splice(i, 1);
    };
  }

  var listeners = [];
  var delegatedForm = null;

  function buildInfo(el, card, parsed) {
    var currentCanonical = parsed ? ((parsed.detached ? '_detached.' : '') + parsed.block + '.' + parsed.field) : null;
    var rawIndex = (card && card.dataset && card.dataset.awfInstance !== undefined)
      ? Number(card.dataset.awfInstance)
      : (parsed && parsed.indexes.length ? parsed.indexes[parsed.indexes.length - 1] : null);

    var info = {
      element: el,
      card: card,
      block: parsed ? parsed.block : null,
      field: parsed ? parsed.field : null,
      detached: parsed ? parsed.detached : false,
      instanceIndexes: parsed && parsed.indexes ? parsed.indexes.slice() : [],
      instanceIndex: rawIndex,
      getFieldContainer: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return containerOf(res.elements);
      },
      getValue: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return valueOf(res.elements);
      },
      setValue: function (target, val) {
        var t = (arguments.length === 1) ? currentCanonical : target;
        var v = (arguments.length === 1) ? target : val;
        var res = resolveForInfo(t, card, parsed);
        return setValueOn(res.elements, v);
      },
      getLabel: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return labelTextOf(containerOf(res.elements));
      },
      setLabel: function (target, text) {
        var t = (arguments.length === 1) ? currentCanonical : target;
        var val = (arguments.length === 1) ? target : text;
        var res = resolveForInfo(t, card, parsed);
        return setLabelTextOn(containerOf(res.elements), val);
      },
      getHelp: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return helpTextOf(containerOf(res.elements));
      },
      setHelp: function (target, text) {
        var t = (arguments.length === 1) ? currentCanonical : target;
        var val = (arguments.length === 1) ? target : text;
        var res = resolveForInfo(t, card, parsed);
        return setHelpTextOn(containerOf(res.elements), val);
      },
      getSectionTitle: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return getSectionTitleFrom(res.elements);
      },
      setSectionTitle: function (target, text) {
        var t = (arguments.length === 1) ? currentCanonical : target;
        var val = (arguments.length === 1) ? target : text;
        var res = resolveForInfo(t, card, parsed);
        return setSectionTitleOn(res.elements, val);
      },
      setGroupOptional: function (groupName, isOptional, options) {
        // From inside an instance, prefer the optional groups of THIS card
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        return setGroupOptional(groupName, isOptional, o);
      },
      isGroupOptional: function (groupName, options) {
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        return isGroupOptional(groupName, o);
      },
      setGroupVisible: function (groupName, isVisible, options) {
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        return setGroupVisible(groupName, isVisible, o);
      },
      isGroupVisible: function (groupName, options) {
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        return isGroupVisible(groupName, o);
      },
      isGroupActive: function (groupName, options) {
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        return isGroupActive(groupName, o);
      },
      onGroupChange: function (groupName, callback, options) {
        var o = {};
        if (options && typeof options === 'object') { for (var k in options) o[k] = options[k]; }
        o.card = o.card || card;
        // Subscriptions from inside an instance only follow THAT parent row
        if (o.instanceIndex == null && card && card.dataset.awfInstance !== undefined) {
          o.instanceIndex = card.dataset.awfInstance;
        }
        return onGroupChange(groupName, callback, o);
      },
      getText: function (target) {
        var res = resolveForInfo(target || currentCanonical, card, parsed);
        return textOf(res.elements);
      },
      getAttribute: function (target, attr) {
        var t = (arguments.length === 1) ? currentCanonical : target;
        var a = (arguments.length === 1) ? target : attr;
        var res = resolveForInfo(t, card, parsed);
        return getAttributeOn(res.elements, a);
      },
      setAttribute: function (target, attr, val) {
        var t = (arguments.length === 2) ? currentCanonical : target;
        var a = (arguments.length === 2) ? target : attr;
        var v = (arguments.length === 2) ? attr : val;
        var res = resolveForInfo(t, card, parsed);
        return setAttributeOn(res.elements, a, v);
      },
      getAttributeValue: function (target, attr) {
        return this.getAttribute.apply(this, arguments);
      },
      setAttributeValue: function (target, attr, val) {
        return this.setAttribute.apply(this, arguments);
      }
    };

    Object.defineProperty(info, 'fieldContainer', {
      get: function () {
        return containerOf([el]);
      },
      enumerable: true,
      configurable: true
    });

    return info;
  }

  function triggerListenerImmediate(listener, targetCard) {
    var form = getForm();
    if (!form) return;
    if (!parseFieldName(listener.fieldName)) return;

    if (targetCard) {
      targetCard._awfRanListeners = targetCard._awfRanListeners || [];
      if (targetCard._awfRanListeners.indexOf(listener) !== -1) {
        return;
      }
      targetCard._awfRanListeners.push(listener);

      var cardControls = controls(targetCard).filter(function (el) {
        return matches(parseFieldName(el.name), listener.fieldName, listener.options) > 0;
      });
      if (cardControls.length > 0) {
        var firstEl = cardControls[0];
        var cardParsed = parseFieldName(firstEl.name);
        var val = valueOf(cardControls);
        try {
          listener.callback(val, buildInfo(firstEl, targetCard, cardParsed));
        } catch (err) {
          console.error('AWF.onChange immediate instance error', err);
        }
      }
      return;
    }

    var cards = Array.prototype.slice.call(form.querySelectorAll(INSTANCE_SELECTOR));
    var executedOnAnyCard = false;

    if (cards.length > 0) {
      cards.forEach(function (card) {
        var cardControls = controls(card).filter(function (el) {
          return matches(parseFieldName(el.name), listener.fieldName, listener.options) > 0;
        });
        if (cardControls.length > 0) {
          executedOnAnyCard = true;
          card._awfRanListeners = card._awfRanListeners || [];
          if (card._awfRanListeners.indexOf(listener) === -1) {
            card._awfRanListeners.push(listener);
            var firstEl = cardControls[0];
            var cardParsed = parseFieldName(firstEl.name);
            var val = valueOf(cardControls);
            try {
              listener.callback(val, buildInfo(firstEl, card, cardParsed));
            } catch (err) {
              console.error('AWF.onChange immediate card error', err);
            }
          }
        }
      });
    }

    if (!executedOnAnyCard) {
      var resolved = resolve(listener.fieldName, listener.options);
      if (resolved.element) {
        var val = valueOf(resolved.elements);
        try {
          listener.callback(val, buildInfo(resolved.element, resolved.card, resolved.parsed));
        } catch (err) {
          console.error('AWF.onChange immediate scalar error', err);
        }
      }
    }
  }

  function initMutationObserver(form) {
    if (typeof MutationObserver === 'undefined' || form._awfObserverInitialized) return;
    form._awfObserverInitialized = true;

    function collectCards(node, acc) {
      if (!node || node.nodeType !== 1) return;
      if (node.matches && node.matches(INSTANCE_SELECTOR)) {
        acc.push(node);
      }
      if (node.querySelectorAll) {
        var sub = node.querySelectorAll(INSTANCE_SELECTOR);
        for (var i = 0; i < sub.length; i++) {
          acc.push(sub[i]);
        }
      }
    }

    var observer = new MutationObserver(function (mutations) {
      var addedCards = [];

      mutations.forEach(function (mutation) {
        if (!mutation.addedNodes || mutation.addedNodes.length === 0) return;
        for (var i = 0; i < mutation.addedNodes.length; i++) {
          collectCards(mutation.addedNodes[i], addedCards);
        }
      });

      if (addedCards.length > 0) {
        var uniqueCards = addedCards.filter(function (c, idx, arr) {
          return arr.indexOf(c) === idx;
        });

        setTimeout(function () {
          uniqueCards.forEach(function (card) {
            listeners.forEach(function (listener) {
              if (listener.options && listener.options.immediate) {
                triggerListenerImmediate(listener, card);
              }
            });
            // Re-apply the persistent readonly locks to the new card subtree
            applyReadonlyLocksInTree(card);
          });
        }, 0);
      }
    });

    observer.observe(form, { childList: true, subtree: true });

    form.addEventListener('awf:instance-added', function (ev) {
      var card = ev.detail && ev.detail.card ? ev.detail.card : ev.target;
      if (card && card.nodeType === 1) {
        var cardsToInit = [];
        collectCards(card, cardsToInit);
        var uniqueCards = cardsToInit.filter(function (c, idx, arr) {
          return arr.indexOf(c) === idx;
        });

        setTimeout(function () {
          uniqueCards.forEach(function (c) {
            listeners.forEach(function (listener) {
              if (listener.options && listener.options.immediate) {
                triggerListenerImmediate(listener, c);
              }
            });
            // A new instance card may carry optional subgroups: run immediate
            // group listeners for the copies living inside the new card
            groupListeners.forEach(function (gl) {
              if (gl.options && gl.options.immediate) {
                findGroupContainers(gl.groupName, c, gl.options).forEach(function (gc) {
                  var st = groupState(gc);
                  if (st) dispatchGroupListener(gl, gc, !!st.active);
                });
              }
            });
            // Re-apply the persistent readonly locks to the new card subtree
            applyReadonlyLocksInTree(c);
          });
        }, 0);
      }
    });
  }

  function ensureDelegation() {
    var form = getForm();
    if (!form || delegatedForm === form) return;
    delegatedForm = form;
    
    var handler = function (event) {
      var el = event.target;
      if (!el || !el.name) return;
      // Group activation switches (_toggle_{Block}[i]...): notify onGroupChange
      // subscribers about the manual activation state change
      if (/^_toggle_([^\[\]]+)((?:\[\d+\])*)$/.test(el.name)) {
        var groupContainer = el.closest('.awf-group-container');
        if (groupContainer && groupContainer.dataset.awfGroup) {
          notifyGroupChange(groupContainer, !!el.checked);
        }
      }
      var parsed = parseFieldName(el.name);
      if (!parsed) return;

      var card = el.closest(INSTANCE_SELECTOR);
      var canonical = (parsed.detached ? '_detached.' : '') + parsed.block + '.' + parsed.field;

      listeners.slice().forEach(function (listener) {
        if (matches(parsed, listener.fieldName, listener.options) === 0) return;
        
        var groupEls = controls(card).filter(function (e) {
          return matches(parseFieldName(e.name), canonical, listener.options) > 0;
        });

        var value = valueOf(groupEls.length ? groupEls : [el]);

        listener._lastValues = listener._lastValues || Object.create(null);
        var controlKey = el.name;
        var serializedVal = JSON.stringify(value);

        if (listener._lastValues[controlKey] === serializedVal) {
          return;
        }
        listener._lastValues[controlKey] = serializedVal;

        try { 
          listener.callback(value, buildInfo(el, card, parsed)); 
        } catch (err) { 
          console.error('AWF.onChange callback error', err); 
        }
      });
    };
       
    form.addEventListener('change', handler);
    form.addEventListener('input', handler);

    initMutationObserver(form);
  }

  // ---- Live field actions ----
  // Runs a live calculation that watches the given fields and writes its
  // result into cfg.targetField on every change. When the computation returns 
  // null (or a NaN number) the target field is EMPTIED.
  // cfg.readonlyTarget locks the target field through AWF.setReadonly.
  //
  // impl.watch:    field name(s) to watch (string or array of strings)
  // impl.compute:  function (scope, helpers) -> result | null
  //                scope: the scope object of the field that changed (or the form if no scope)
  //                helpers: { getScore(scope, key), numberOrNull(value) } 
  // impl.decimals: optional number; when present and the result is numeric, round to that many decimals
  function runFieldAction(cfg, impl) {
    if (!cfg || !cfg.targetField) return function () {};
    impl = impl || {};
    var watch = Array.isArray(impl.watch) ? impl.watch : [impl.watch];

    // Returns the numeric score of a field (or null when empty or non-numeric)
    function getScore(target, key) {
      var score = target.getAttribute(key, 'score');
      if (score !== null && score !== undefined) {
        var value = Array.isArray(score) ? sumScores(score) : score;
        if (value !== null) return value;
      }
      return numberOrNull(target.getValue(key));
    }

    // Sum of the numeric values of a list of raw values (string, number, boolean, null, undefined), ignoring empty or non-numeric
    function sumScores(values) {
      var total = null;
      values.forEach(function (v) {
        var n = numberOrNull(v);
        if (n !== null) total = (total === null ? 0 : total) + n;
      });
      return total;
    }

    // Numeric value of a raw value (string, number, boolean, null, undefined), or null when empty or non-numeric
    function numberOrNull(value) {
      if (typeof value === 'boolean') return value ? 1 : null;
      if (Array.isArray(value)) return sumScores(value);
      if (value === null || value === undefined || value === '') return null;
      var n = parseFloat(value);
      return isNaN(n) ? null : n;
    }

    var helpers = { getScore: getScore, numberOrNull: numberOrNull };

    var updating = false;
    var initializing = true;
    var initialScopes = [];   // one {card, scope} per scope seen at load time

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

    function recalculate(scope) {
      if (initializing) { recordScope(scope); return; }
      if (updating) return;
      var target = scope || api;
      var result = impl.compute ? impl.compute(target, helpers) : null;
      if (result === null || (typeof result === 'number' && isNaN(result))) {
        clearTarget(target, cfg.targetField);
        return;
      }
      if (typeof impl.decimals === 'number' && typeof result === 'number') {
        result = Number(result.toFixed(impl.decimals));
      }
      updating = true;
      try { target.setValue(cfg.targetField, result); } finally { updating = false; }
    }

    watch.forEach(function (key) {
      // The onChange callback signature is (value, scope): forward only the scope
      api.onChange(key, function (value, scope) { recalculate(scope); }, { immediate: true });
    });
    initializing = false;

    // Initial calculation: run once per scope seen at load time (or once for the form if no scopes)
    function runInitial() {
      if (initialScopes.length === 0) {
        recalculate(null);
      } else {
        for (var s = 0; s < initialScopes.length; s++) {
          recalculate(initialScopes[s].scope);
        }
      }
    }
    runInitial();

    if (cfg.readonlyTarget) api.setReadonly(cfg.targetField, true);

    return recalculate;
  }

  var api = {
    form: getForm(),
    wrapper: getWrapper(),
    parseFieldName: parseFieldName,
    resolve: function (target, options) { return resolve(target, options); },
    getFieldContainer: function (target, options) { return containerOf(resolve(target, options).elements); },
    getValue: function (target, options) { return valueOf(resolve(target, options).elements); },
    setValue: function (target, value, options) { return setValueOn(resolve(target, options).elements, value); },
    getText: function (target, options) { return textOf(resolve(target, options).elements); },
    getLabel: function (target, options) { return labelTextOf(containerOf(resolve(target, options).elements)); },
    setLabel: function (target, text, options) { return setLabelTextOn(containerOf(resolve(target, options).elements), text); },
    getHelp: function (target, options) { return helpTextOf(containerOf(resolve(target, options).elements)); },
    setHelp: function (target, text, options) { return setHelpTextOn(containerOf(resolve(target, options).elements), text); },
    getSectionTitle: function (target, options) { return getSectionTitleFrom(resolve(target, options).elements); },
    setSectionTitle: function (target, text, options) { return setSectionTitleOn(resolve(target, options).elements, text); },
    setGroupOptional: function (groupName, isOptional, options) { return setGroupOptional(groupName, isOptional, options); },
    isGroupOptional: function (groupName, options) { return isGroupOptional(groupName, options); },
    setGroupVisible: function (groupName, isVisible, options) { return setGroupVisible(groupName, isVisible, options); },
    isGroupVisible: function (groupName, options) { return isGroupVisible(groupName, options); },
    isGroupActive: function (groupName, options) { return isGroupActive(groupName, options); },
    onGroupChange: function (groupName, callback, options) { return onGroupChange(groupName, callback, options); },
    getAttribute: function (target, attr, options) { return getAttributeOn(resolve(target, options).elements, attr); },
    setAttribute: function (target, attr, value, options) { return setAttributeOn(resolve(target, options).elements, attr, value); },
    getAttributeValue: function (target, attr, options) { return getAttributeOn(resolve(target, options).elements, attr); },
    setAttributeValue: function (target, attr, value, options) { return setAttributeOn(resolve(target, options).elements, attr, value); },
    setReadonly: function (target, isReadonly, options) { return setReadonly(target, isReadonly, options); },
    runFieldAction: function (cfg, impl) { return runFieldAction(cfg, impl); },
    onChange: function (fieldName, callback, options) {
      if (typeof callback !== 'function') return function () {};
      var opts = options || {};
      var listener = { fieldName: fieldName, callback: callback, options: opts };
      listeners.push(listener);
      ensureDelegation();

      if (opts.immediate) {
        triggerListenerImmediate(listener);
      }

      return function off() {
        var i = listeners.indexOf(listener);
        if (i >= 0) listeners.splice(i, 1);
      };
    }
  };

  window.AWF_FORMS = window.AWF_FORMS || {};
  window.AWF_LIST = window.AWF_LIST || [];
  window.AWF_FORMS[FORM_ID] = api;
  if (WRAPPER_ID) window.AWF_FORMS[WRAPPER_ID] = api;
  if (window.AWF_LIST.indexOf(api) < 0) window.AWF_LIST.push(api);
  if (api.wrapper) api.wrapper.AWF = api;

  function findApi(target) {
    if (target == null) {
      return window.AWF_LIST.length === 1 ? window.AWF_LIST[0] : null;
    }
    if (typeof target === 'string') {
      return window.AWF_FORMS[target] || null;
    }
    if (target.nodeType === 1) {
      var f = target.closest ? target.closest('form') : null;
      if (f) {
        for (var i = 0; i < window.AWF_LIST.length; i++) {
          if (window.AWF_LIST[i].form === f) return window.AWF_LIST[i];
        }
      }
      var w = target.closest ? target.closest('[id^="stic-awf-"]') : null;
      if (w && window.AWF_FORMS[w.id]) return window.AWF_FORMS[w.id];
    }
    return null;
  }

  function scoped(method, args, options) {
    var formTarget = options && typeof options === 'object' ? options.form : null;
    var resolved = findApi(formTarget);
    if (!resolved) {
      console.error('AWF: no form resolved. With several AWF forms on a page pass options.form (or use AWF.for(formId)).');
      return null;
    }
    return resolved[method].apply(resolved, args);
  }

  if (!window.AWF) {
    window.AWF = {
      forms: window.AWF_FORMS,
      list: window.AWF_LIST,
      for: function (target) { return findApi(target); },
      resolve: function (target, options) { return scoped('resolve', [target, options], options); },
      getFieldContainer: function (target, options) { return scoped('getFieldContainer', [target, options], options); },
      getValue: function (target, options) { return scoped('getValue', [target, options], options); },
      setValue: function (target, value, options) { return scoped('setValue', [target, value, options], options); },
      getText: function (target, options) { return scoped('getText', [target, options], options); },
      getLabel: function (target, options) { return scoped('getLabel', [target, options], options); },
      setLabel: function (target, text, options) { return scoped('setLabel', [target, text, options], options); },
      getHelp: function (target, options) { return helpTextOf(containerOf(resolve(target, options).elements)); },
      setHelp: function (target, text, options) { return setHelpTextOn(containerOf(resolve(target, options).elements), text); },
      getAttribute: function (target, attr, options) { return scoped('getAttribute', [target, attr, options], options); },
      setAttribute: function (target, attr, value, options) { return scoped('setAttribute', [target, attr, value, options], options); },
      getAttributeValue: function (target, attr, options) { return scoped('getAttributeValue', [target, attr, options], options); },
      setAttributeValue: function (target, attr, value, options) { return scoped('setAttributeValue', [target, attr, value, options], options); },
      setReadonly: function (target, isReadonly, options) { return scoped('setReadonly', [target, isReadonly, options], options); },
      runFieldAction: function (cfg, impl) { return scoped('runFieldAction', [cfg, impl], cfg); },
      onChange: function (fieldName, callback, options) { return scoped('onChange', [fieldName, callback, options], options); },
      getSectionTitle: function (target, options) { return scoped('getSectionTitle', [target, options], options); },
      setSectionTitle: function (target, text, options) { return scoped('setSectionTitle', [target, text, options], options); },
      setGroupOptional: function (groupName, isOptional, options) { return scoped('setGroupOptional', [groupName, isOptional, options], options); },
      isGroupOptional: function (groupName, options) { return scoped('isGroupOptional', [groupName, options], options); },
      setGroupVisible: function (groupName, isVisible, options) { return scoped('setGroupVisible', [groupName, isVisible, options], options); },
      isGroupVisible: function (groupName, options) { return scoped('isGroupVisible', [groupName, options], options); },
      isGroupActive: function (groupName, options) { return scoped('isGroupActive', [groupName, options], options); },
      onGroupChange: function (groupName, callback, options) { return scoped('onGroupChange', [groupName, callback, options], options); },
      parseFieldName: parseFieldName
    };
  } else {
    window.AWF.forms = window.AWF_FORMS;
    window.AWF.list = window.AWF_LIST;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ensureDelegation);
  } else {
    ensureDelegation();
  }
})();
JS;
        return str_replace(
            ['__AWF_FORM_ID__', '__AWF_WRAPPER_ID__'],
            [
                json_encode((string)$formId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
                json_encode((string)$wrapperId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
            ],
            $js
        );
    }

    /**
     * Helper to decode Base64 safely
     * If the string contains '<', we assume it's already decoded (to avoid double decoding). 
     * If the string is not valid Base64 or doesn't decode to UTF-8, we return it as is (also to avoid double decoding or invalid data).
     * This allows users to input either raw JS or Base64-encoded JS in the custom_js field without worrying about the format, while preventing potential issues with invalid data. 
     * @param string $data The input string that may be Base64-encoded or raw
     */
    private function decode(string $data): string {
        if (empty($data)) return '';
        if (strpos($data, '<') !== false) return $data; 

        $decoded = base64_decode($data, true);
        if ($decoded === false) return $data;
        if (!mb_detect_encoding($decoded, 'UTF-8', true)) return $data;
        
        return $decoded;
    }

    /**
     * Normalizes a theme color to a 3/6-digit hex, falling back to the theme
     * default when the stored value cannot be converted to RGB.
     *
     * @param string $color    Stored theme color (may be "", "white", "#12345"…)
     * @param string $fallback Default hex to use when $color is not usable
     * @return string          A hex string safe to feed hex2rgb()/getContrastColor()
     */
    private function validThemeHex(?string $color, string $fallback): string
    {
        $hex = ltrim(trim((string) $color), '#');
        if (preg_match('/^(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) !== 1) {
            $hex = ltrim(trim($fallback), '#');
        }
        return '#' . $hex;
    }

    /**
     * Helper function to manage indentation and new lines in the generated HTML for better readability. 
     *  - If $inc is '+', it increases the indentation level for subsequent lines.
     *  - If $inc is '-', it decreases the indentation level for subsequent lines.
     *  - It returns a string that consists of a newline character followed by spaces corresponding to the current indentation level.
     * 
     * @param string|null $inc Optional parameter to adjust indentation level ('+' to increase, '-' to decrease)
     * @return string A newline character followed by spaces for indentation, improving the readability of the generated HTML
     */
    private function newLine(?string $inc = ''){
        if ($inc=='+') 
            return "\r\n".str_repeat('  ', ++$this->indent);;

        if ($inc=='-') 
            return "\r\n".str_repeat('  ', --$this->indent);;

        return "\r\n".str_repeat('  ', $this->indent);;
    }

    /**
     * Gets the css class name for the control
     * Returns null if no icon is needed for the subtype
     * Supported subtypes with icons: text_email, text_tel, text_url, text_password, number, date, date_time, date_datetime
     * 
     * @param string $subtype The subtype of the field (e.g., 'text_email', 'number', etc.)
     * @return string|null The CSS class name for the icon if the subtype is supported,
     */
    private function getIconClass(string $subtype): ?string {
        $icons = ['text_email', 'text_tel', 'text_url', 'text_password', 'number', 'date', 'date_time', 'date_datetime', 'file_upload'];
        if (in_array($subtype, $icons)) {
            return 'awf-icon-' . str_replace('_', '-', $subtype);
        }
        return null;
    }

    /**
     * Provides the SVG icon definitions for supported field subtypes that require icons (e.g., email, telephone, URL).
     * This method returns an associative array where the keys are the subtype identifiers and the values are the corresponding SVG strings.
     * The icons are styled with a default color and can be used in the form controls to visually indicate the type of input expected (e.g., an envelope icon for email fields).
     * 
     * @param array $usedSubtypes An optional array of subtypes that are actually used in the form, allowing for optimization by only including necessary icons. If empty, all supported icons will be returned.
     * @return array An associative array mapping field subtypes to their corresponding SVG icon strings, used for rendering icons in form controls
     */
    private function getSvgIconsData(array $usedSubtypes = []): array {
        // Icon color
        $hexColor = '#6c757d';
        
        $definitions = [
            'text_email' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-envelope" viewBox="0 0 16 16"><path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1zm13 2.383-4.708 2.825L15 11.105zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741M1 11.105l4.708-2.897L1 5.383z"/></svg>',
            'text_tel' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-telephone" viewBox="0 0 16 16"><path d="M3.654 1.328a.678.678 0 0 0-1.015-.063L1.605 2.3c-.483.484-.661 1.169-.45 1.77a17.6 17.6 0 0 0 4.168 6.608 17.6 17.6 0 0 0 6.608 4.168c.601.211 1.286.033 1.77-.45l1.034-1.034a.678.678 0 0 0-.063-1.015l-2.307-1.794a.68.68 0 0 0-.58-.122l-2.19.547a1.75 1.75 0 0 1-1.657-.459L5.482 8.062a1.75 1.75 0 0 1-.46-1.657l.548-2.19a.68.68 0 0 0-.122-.58zM1.884.511a1.745 1.745 0 0 1 2.612.163L6.29 2.98c.329.423.445.974.315 1.494l-.547 2.19a.68.68 0 0 0 .178.643l2.457 2.457a.68.68 0 0 0 .644.178l2.189-.547a1.75 1.75 0 0 1 1.494.315l2.306 1.794c.829.645.905 1.87.163 2.611l-1.034 1.034c-.74.74-1.846 1.065-2.877.702a18.6 18.6 0 0 1-7.01-4.42 18.6 18.6 0 0 1-4.42-7.009c-.362-1.03-.037-2.137.703-2.877z"/></svg>',
            'text_url' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-link-45deg" viewBox="0 0 16 16"><path d="M4.715 6.542 3.343 7.914a3 3 0 1 0 4.243 4.243l1.828-1.829A3 3 0 0 0 8.586 5.5L8 6.086a1 1 0 0 0-.154.199 2 2 0 0 1 .861 3.337L6.88 11.45a2 2 0 1 1-2.83-2.83l.793-.792a4 4 0 0 1-.128-1.287z"/><path d="M6.586 4.672A3 3 0 0 0 7.414 9.5l.775-.776a2 2 0 0 1-.896-3.346L9.12 3.55a2 2 0 1 1 2.83 2.83l-.793.792c.112.42.155.855.128 1.287l1.372-1.372a3 3 0 1 0-4.243-4.243z"/></svg>',
            'text_password' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-lock" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 0a4 4 0 0 1 4 4v2.05a2.5 2.5 0 0 1 2 2.45v5a2.5 2.5 0 0 1-2.5 2.5h-7A2.5 2.5 0 0 1 2 13.5v-5a2.5 2.5 0 0 1 2-2.45V4a4 4 0 0 1 4-4M4.5 7A1.5 1.5 0 0 0 3 8.5v5A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-5A1.5 1.5 0 0 0 11.5 7zM8 1a3 3 0 0 0-3 3v2h6V4a3 3 0 0 0-3-3"/></svg>',
            'number' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-hash" viewBox="0 0 16 16"><path d="M8.39 12.648a1 1 0 0 0-.015.18c0 .305.21.508.5.508.266 0 .492-.172.555-.477l.554-2.703h1.204c.421 0 .617-.234.617-.547 0-.312-.188-.53-.617-.53h-.985l.516-2.524h1.265c.43 0 .618-.227.618-.547 0-.313-.188-.524-.618-.524h-1.046l.476-2.304a1 1 0 0 0 .016-.164.51.51 0 0 0-.516-.516.54.54 0 0 0-.539.43l-.523 2.554H7.617l.477-2.304c.008-.04.015-.118.015-.164a.51.51 0 0 0-.523-.516.54.54 0 0 0-.531.43L6.53 5.484H5.414c-.43 0-.617.22-.617.532s.187.539.617.539h.906l-.515 2.523H4.609c-.421 0-.609.219-.609.531s.188.547.61.547h.976l-.516 2.492c-.008.04-.015.125-.015.18 0 .305.21.508.5.508.265 0 .492-.172.554-.477l.555-2.703h2.242zm-1-6.109h2.266l-.515 2.563H6.859l.532-2.563z"/></svg>',
            'date' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-calendar" viewBox="0 0 16 16"><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/></svg>',
            'date_time' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-clock" viewBox="0 0 16 16"><path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/></svg>',
            'file_upload' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-arrow-up" viewBox="0 0 16 16"><path d="M8.5 11.5a.5.5 0 0 1-1 0V7.707L6.354 8.854a.5.5 0 1 1-.708-.708l2-2a.5.5 0 0 1 .708 0l2 2a.5.5 0 0 1-.708.708L8.5 7.707z"/><path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2M9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5z"/></svg>',
            'file_browse' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-folder2-open" viewBox="0 0 16 16"><path d="M1 3.5A1.5 1.5 0 0 1 2.5 2h2.764c.958 0 1.76.56 2.311 1.184C7.985 3.648 8.48 4 9 4h4.5A1.5 1.5 0 0 1 15 5.5v.64c.57.265.94.876.856 1.546l-.64 5.124A2.5 2.5 0 0 1 12.733 15H3.266a2.5 2.5 0 0 1-2.481-2.19l-.64-5.124A1.5 1.5 0 0 1 1 6.14zM2 6h12v-.5a.5.5 0 0 0-.5-.5H9c-.964 0-1.71-.629-2.174-1.154C6.374 3.334 5.82 3 5.264 3H2.5a.5.5 0 0 0-.5.5zm-.367 1a.5.5 0 0 0-.496.562l.64 5.124A1.5 1.5 0 0 0 3.266 14h9.468a1.5 1.5 0 0 0 1.489-1.314l.64-5.124A.5.5 0 0 0 14.367 7z"/></svg>',
            'file_clear' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x" viewBox="0 0 16 16"><path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/></svg>',
        ];
        $definitions['date_datetime'] = $definitions['date'];

        $cssRules = [];
        foreach ($definitions as $type => $svg) {
            // Only process if the form uses this input subtype
            if (empty($usedSubtypes) || isset($usedSubtypes[$type]) || (($type === 'file_browse' || $type === 'file_clear') && isset($usedSubtypes['file_upload']))) {
                $svgColored = str_replace('currentColor', $hexColor, $svg);
                $encoded = base64_encode($svgColored);
                $dataUri = "data:image/svg+xml;base64,{$encoded}";
                
                if ($type === 'file_browse' || $type === 'file_clear') {
                    $className = 'awf-btn-' . str_replace('_', '-', $type);
                    $cssRules[] = "\n#%WRAPPER_ID% .{$className} { background-image: url(\"{$dataUri}\"); background-repeat: no-repeat; background-position: center; min-width: 2rem; }";
                } else {
                    $className = 'awf-icon-' . str_replace('_', '-', $type);
                    $cssRules[] = "\n#%WRAPPER_ID% .{$className} { background-image: url(\"{$dataUri}\"); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 1rem 1rem; padding-right: 2.5rem !important; }";
                }
            }
        }
        return $cssRules;
    }

    /**
     * Generates the CSS for the chevron toggle icon used in collapsible sections of the form.
     * The method creates a base64-encoded SVG of a chevron icon, which is then embedded as a background image in the CSS. 
     * The CSS also includes styles for the toggle behavior, such as rotation when the section is expanded. 
     * The color of the icon is set to a default value, and the method returns the complete CSS string that can be included in the form's styles.
     * 
     * @param string $wrapperId The unique identifier for the form wrapper, used to scope the CSS rules to the specific form instance
     * @return string The generated CSS string for the chevron toggle icon, including the base64-encoded SVG and styles for the toggle behavior
     */
    private function getChevronCss(string $wrapperId): string {
        $color = '#6c757d';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-down" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708"/></svg>';
        $svgColored = str_replace('currentColor', $color, $svg);
        $encoded = base64_encode($svgColored);
        $dataUri = "data:image/svg+xml;base64,{$encoded}";

        return "
/* Chevron Toggle Icon */
#{$wrapperId} .awf-icon-toggle {
  display: inline-block;
  width: 1.25em;
  height: 1.25em;
  background-image: url(\"{$dataUri}\");
  background-repeat: no-repeat;
  background-position: center;
  background-size: contain;
  transition: transform 0.2s ease-in-out;
  vertical-align: middle;
}
/* Rotation state managed by class */
#{$wrapperId} .awf-icon-toggle.open {
  transform: rotate(180deg);
}";
    }

}
