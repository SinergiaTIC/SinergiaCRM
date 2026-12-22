<?php
/**
 * Adds the "stic_identification_number_c" field to the unified (global) search of
 * the Accounts and Contacts modules in instances that already have their own
 * SearchFields.php and listviewdefs.php files in custom, since those files
 * override the ones shipped in the core.
 *
 * For each module (Accounts, Contacts):
 *   1. custom/modules/<Module>/metadata/SearchFields.php
 *      - Adds 'stic_identification_number_c' => array('query_type' => 'default')
 *        so the field can be searched by the unified search.
 *   2. custom/modules/<Module>/metadata/listviewdefs.php
 *      - Marks 'STIC_IDENTIFICATION_NUMBER_C' with 'default' => true (adding the
 *        field if it is missing) so the matching value is shown in the global
 *        search results, and as a default column in the list view.
 */

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$GLOBALS['log']->info(__FILE__ . '(' . __LINE__ . ') >> Running AddIdentificationNumberToUnifiedSearch script');

$field = 'stic_identification_number_c';
$fieldUpper = strtoupper($field);

$modules = array('Accounts', 'Contacts');

foreach ($modules as $module) {

    // 1 - Add the search field to the custom SearchFields.php
    $searchFieldsFile = 'custom/modules/' . $module . '/metadata/SearchFields.php';
    if (!file_exists($searchFieldsFile)) {
        echo '[' . $module . '] File not found ---> skip: ' . $searchFieldsFile . "\n";
    } else {
        include $searchFieldsFile;
        if (!isset($searchFields[$module]) || !is_array($searchFields[$module])) {
            echo '[' . $module . '] Unexpected SearchFields content ---> skip: ' . $searchFieldsFile . "\n";
        } elseif (isset($searchFields[$module][$field])) {
            echo '[' . $module . '] Search field already exists ---> skip: ' . $searchFieldsFile . "\n";
        } else {
            $searchFields[$module][$field] = array(
                'query_type' => 'default',
            );
            if (write_array_to_file("searchFields['" . $module . "']", $searchFields[$module], $searchFieldsFile)) {
                echo '[' . $module . '] Search field added ---> updated: ' . $searchFieldsFile . "\n";
            } else {
                echo '[' . $module . '] There was a problem saving the file: ' . $searchFieldsFile . "\n";
            }
        }
    }
    unset($searchFields);

    // 2 - Show the field in the global search results of the custom listviewdefs.php
    $listViewDefsFile = 'custom/modules/' . $module . '/metadata/listviewdefs.php';
    if (!file_exists($listViewDefsFile)) {
        echo '[' . $module . '] File not found ---> skip: ' . $listViewDefsFile . "\n";
    } else {
        include $listViewDefsFile;
        if (!isset($listViewDefs[$module]) || !is_array($listViewDefs[$module])) {
            echo '[' . $module . '] Unexpected listviewdefs content ---> skip: ' . $listViewDefsFile . "\n";
        } else {
            $listViewDefsUpdated = false;
            if (!isset($listViewDefs[$module][$fieldUpper]) || !is_array($listViewDefs[$module][$fieldUpper])) {
                // Field definition as shipped in the core metadata
                $listViewDefs[$module][$fieldUpper] = array(
                    'type' => 'varchar',
                    'default' => true,
                    'studio' => 'visible',
                    'label' => 'LBL_STIC_IDENTIFICATION_NUMBER',
                    'width' => '10%',
                );
                $listViewDefsUpdated = true;
            }
            if (empty($listViewDefs[$module][$fieldUpper]['default'])) {
                $listViewDefs[$module][$fieldUpper]['default'] = true;
                $listViewDefsUpdated = true;
            }
            if ($listViewDefsUpdated) {
                if (write_array_to_file("listViewDefs['" . $module . "']", $listViewDefs[$module], $listViewDefsFile)) {
                    echo '[' . $module . '] Field added/shown as default column ---> updated: ' . $listViewDefsFile . "\n";
                } else {
                    echo '[' . $module . '] There was a problem saving the file: ' . $listViewDefsFile . "\n";
                }
            } else {
                echo '[' . $module . '] Field already shown as default column ---> skip: ' . $listViewDefsFile . "\n";
            }
        }
    }
    unset($listViewDefs);
}

// 3 - Remove the unified search cache so it is rebuilt with the new metadata
$unifiedSearchCacheFile = sugar_cached('modules/unified_search_modules.php');
if (file_exists($unifiedSearchCacheFile)) {
    unlink($unifiedSearchCacheFile);
    echo 'Unified search cache removed ---> it will be rebuilt on the next search: ' . $unifiedSearchCacheFile . "\n";
} else {
    echo 'Unified search cache not found ---> skip: ' . $unifiedSearchCacheFile . "\n";
}

$GLOBALS['log']->info(__FILE__ . '(' . __LINE__ . ') >> End of AddIdentificationNumberToUnifiedSearch script');
