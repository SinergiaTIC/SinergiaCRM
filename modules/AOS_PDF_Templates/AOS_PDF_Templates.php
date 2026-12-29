<?php
/**
 * Products, Quotations & Invoices modules.
 * Extensions to SugarCRM
 * @package Advanced OpenSales for SugarCRM
 * @subpackage Products
 * @copyright SalesAgility Ltd http://www.salesagility.com
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU AFFERO GENERAL PUBLIC LICENSE as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU AFFERO GENERAL PUBLIC LICENSE
 * along with this program; if not, see http://www.gnu.org/licenses
 * or write to the Free Software Foundation,Inc., 51 Franklin Street,
 * Fifth Floor, Boston, MA 02110-1301  USA
 *
 * @author SalesAgility Ltd <support@salesagility.com>
 */

/**
 * THIS CLASS IS FOR DEVELOPERS TO MAKE CUSTOMIZATIONS IN
 */
require_once('modules/AOS_PDF_Templates/AOS_PDF_Templates_sugar.php');
#[\AllowDynamicProperties]
class AOS_PDF_Templates extends AOS_PDF_Templates_sugar
{
    public function __construct()
    {
        parent::__construct();
        // STIC-Custom 20220124 MHP - Set in pdf_template_type_dom an ordered list with the names of the modules displayed in the menu tabs in the current user's language  
        // STIC#564   
        global $app_list_strings;
        $app_list_strings['pdf_template_type_dom'] = static::loadTabModules();
        // END STIC-Custom        
    }


    /**
     * @deprecated deprecated since version 7.6, PHP4 Style Constructors are deprecated and will be remove in 7.8, please update your code, use __construct instead
     */
    public function AOS_PDF_Templates()
    {
        $deprecatedMessage = 'PHP4 Style Constructors are deprecated and will be remove in 7.8, please update your code';
        if (isset($GLOBALS['log'])) {
            $GLOBALS['log']->deprecated($deprecatedMessage);
        } else {
            trigger_error($deprecatedMessage, E_USER_DEPRECATED);
        }
        self::__construct();
    }

    // STIC-Custom 20220124 MHP - Create loadTabModules function
    // STIC#564  
    /**
     * Returns an ordered list with the names of the modules displayed in the menu tabs in the current user's language
     * @return array
     */
    public static function loadTabModules()
    {
        global $app_list_strings;
        // STIC-Custom 20250128 ART - Tracker Module
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/211
        global $current_user;
        // END STIC-Custom
        include_once 'modules/MySettings/TabController.php';
        $controller = new TabController();
        $currentTabs = $controller->get_system_tabs();

        // Modules to be excluded
        $excludedModules = ['Home', 'Calendar'];

        $modules = array();
        foreach($currentTabs as $key => $mod){
            if (!in_array($mod, $excludedModules)) {
                $modules[$key] = (isset($app_list_strings['moduleList'][$key])) ? $app_list_strings['moduleList'][$key] : $key;
            }
        }
        // STIC-Custom 20250128 ART - Tracker Module
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/211
        // Generate pdf document of the Trackers module if the user is admin
        if ($current_user->is_admin) {
            // Include 'Trackers' module in the list
            $modules['Trackers'] = $app_list_strings['moduleList']['Trackers'];
        }
        // END STIC-Custom

        // STIC-Custom 20250716 JCH - Add 'Users' module to the list if the user is admin (for  Signatures)
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/726
        if($current_user->is_admin) {
            // Include 'Users' module in the list if the user is admin
            $modules['Users'] = $app_list_strings['moduleList']['Users'];
        }
        // END STIC-Custom

        asort($modules);
        return $modules;
    }
    // END STIC-Custom    
     
    public function cleanBean()
    {
        // STIC-Custom 20261222 ART - Allow background-image and other url() CSS values in template styles
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/
    //     parent::cleanBean();
    //     $this->pdfheader = purify_html($this->pdfheader, ['HTML.ForbiddenElements' => ['iframe' => true]]);
    //     $this->description = purify_html($this->description, ['HTML.ForbiddenElements' => ['iframe' => true]]);
    //     $this->pdffooter = purify_html($this->pdffooter, ['HTML.ForbiddenElements' => ['iframe' => true]]);
    // }
        // parent::cleanBean() also purifies the longtext fields with the stock
        // purify_html(), which strips the url('...') values of the style attributes
        // (its double decode + re-purification corrupts the attribute and the CSS
        // declaration is lost). The template fields are removed from the generic
        // cleaning and purified afterwards with sticPurifyKeepingCssUrls(), which
        // keeps the url() values of the styles (the url() declarations are replaced
        // by harmless 'property:inherit' placeholders that survive HTMLPurifier and
        // are restored afterwards). Everything else keeps being sanitized the same.
        $templateFields = ['pdfheader', 'description', 'pdffooter'];
        $templateValues = [];
        foreach ($templateFields as $templateField) {
            $templateValues[$templateField] = $this->$templateField ?? '';
            unset($this->$templateField);
        }
        parent::cleanBean();
        foreach ($templateFields as $templateField) {
            $this->$templateField = $this->sticPurifyKeepingCssUrls($templateValues[$templateField]);
        }
    }

    /**
     * Purifies an HTML template field keeping the url() values of the style attributes.
     * Returns the value entity encoded, with the same contract as purify_html().
     * @param string|null $value
     * @return string
     */
    private function sticPurifyKeepingCssUrls(?string $value): string
    {
        if (($value ?? '') === '') {
            return '';
        }

        $options = [
            'HTML.ForbiddenElements' => ['iframe' => true],
            // Keep duplicated CSS declarations so the ordered restoration matches
            'CSS.AllowDuplicates' => true,
        ];

        $html = from_html((string) $value);

        if (stripos($html, 'url(') === false) {
            return purify_html((string) $value, $options);
        }

        // Normalize the double quotes of url("...") to single quotes, so no nested
        // double quotes break the style attribute protection below
        $html = preg_replace('/url\(\s*"(.*?)"\s*\)/i', "url('$1')", $html);

        // Replace the CSS declarations that contain url() with 'property:inherit'
        $originals = [];
        $protected = $this->sticProtectCssUrlDeclarations($html, $originals);

        // Purify with the standard mechanism (protected declarations survive untouched)
        $purified = from_html(purify_html(to_html($protected), $options));

        // Restore the original declarations in the same order
        $restored = $this->sticRestoreCssUrlDeclarations($purified, $originals);

        return to_html($restored);
    }

    /**
     * Replaces the url() values of every style attribute by 'property:inherit'
     * placeholders, keeping the original declarations for a later restoration.
     * @param string $html Decoded HTML
     * @param array $originals Collected original declarations (by reference)
     * @return string
     */
    private function sticProtectCssUrlDeclarations(string $html, array &$originals): string
    {
        return preg_replace_callback(
            '/(<[a-zA-Z][^>]*?\sstyle\s*=\s*)(\'[^\']*\'|"[^"]*")/is',
            function (array $matches) use (&$originals): string {
                $quote = $matches[2][0];
                $style = substr($matches[2], 1, -1);
                return $matches[1] . $quote . $this->sticProtectDeclarationsInStyle($style, $originals) . $quote;
            },
            $html
        );
    }

    /**
     * Protects the declarations of a single style attribute value. Splits the
     * declarations respecting the CSS quoted strings, and replaces by
     * 'property:inherit' every declaration whose value contains url().
     * @param string $style Style attribute value
     * @param array $originals Collected original declarations (by reference)
     * @return string
     */
    private function sticProtectDeclarationsInStyle(string $style, array &$originals): string
    {
        // Split the declarations respecting the quoted strings
        $declarations = [];
        $accum = '';
        $quote = null;
        $length = strlen($style);
        for ($i = 0; $i < $length; $i++) {
            $char = $style[$i];
            if ($quote !== null) {
                $accum .= $char;
                if ($char === $quote) {
                    $quote = null;
                }
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
                $accum .= $char;
            } elseif ($char === ';') {
                $declarations[] = $accum;
                $accum = '';
            } else {
                $accum .= $char;
            }
        }
        if (trim($accum) !== '') {
            $declarations[] = $accum;
        }

        foreach ($declarations as $index => $declaration) {
            if (stripos($declaration, 'url(') === false) {
                continue;
            }
            if (!preg_match('/^\s*([a-zA-Z-]+)\s*:\s*(.*)$/s', $declaration, $matches)) {
                continue;
            }
            $property = $matches[1];
            // Same sanitation as HTMLPurifier applies to CSS URIs, so the restored
            // declaration can not break the style attribute structure
            $value = str_replace(['"', '\\', "\n", "\x0c", "\r"], '', trim($matches[2]));
            $originals[] = ['property' => $property, 'value' => $value];
            $declarations[$index] = $property . ':inherit';
        }

        return implode(';', $declarations);
    }

    /**
     * Restores the original declarations replaced by 'property:inherit' placeholders,
     * in the same order they were protected.
     * @param string $html Purified HTML
     * @param array $originals Original declarations collected during the protection
     * @return string
     */
    private function sticRestoreCssUrlDeclarations(string $html, array $originals): string
    {
        if (empty($originals)) {
            return $html;
        }

        $queue = [];
        foreach ($originals as $original) {
            $queue[strtolower($original['property'])][] = $original['value'];
        }

        return preg_replace_callback(
            '/([a-zA-Z-]+)\s*:\s*inherit\s*;/i',
            function (array $matches) use (&$queue): string {
                $property = strtolower($matches[1]);
                if (empty($queue[$property])) {
                    return $matches[0];
                }
                // The raw value is inserted because the caller encodes the whole
                // HTML with to_html() at the end (encoding it here too would
                // double encode the entities)
                return $matches[1] . ':' . array_shift($queue[$property]) . ';';
            },
            $html
        );
    }
    // END STIC-Custom
}
