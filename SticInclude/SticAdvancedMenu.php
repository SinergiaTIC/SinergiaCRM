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

/**
 * Generates an HTML menu from a list of items, filtering out invalid nodes.
 *
 * This function builds an HTML list for a navigation menu using a recursive
 * structure. It filters out menu items that don't correspond to valid modules
 * and don't have valid children. It also handles custom URLs embedded in menu items.
 * The function relies on global variables to obtain the corresponding texts for
 * the menu items and respects configuration for displaying icons and the "All" menu.
 *
 * @param array $items The menu items to process, each item can contain subitems and custom URLs.
 * @param bool $isFirstLevel Indicates if it's the top level of the menu.
 * @param array|null $validTabs Array of valid tabs/modules for the current user.
 * @return string The generated HTML code for the menu.
 */
function generateMenu($items, $isFirstLevel = true, $validTabs = null)
{
    global $app_list_strings, $app_strings, $current_user, $sugar_config;
    
    require_once 'modules/ModuleBuilder/Module/IconRepository.php';

    if (!empty($_REQUEST['lang']) && is_string($_REQUEST['lang'])) {
        $app_strings = return_application_language($_REQUEST['lang']);
    }

    // Initialize valid tabs if not provided
    if ($validTabs === null) {
        require_once 'modules/MySettings/TabController.php';
        $controller = new TabController();
        $validTabs = $controller->get_tabs($current_user)[0];
        foreach ($validTabs as $key => $value) {
            $validTabs[$key] = $app_list_strings['moduleList'][$key];
        }
        asort($validTabs);
    }

    $html = '';
    $validItemsCount = 0;

    $module = $_REQUEST['module'];
    
    $recents = array();
    $favs = array();

    // Add the new menu icon as the first item if it's the first level
    if ($isFirstLevel) {
        // STIC-Custom 20261218 ESE - Advanced Menu
        // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
        // Resolve "Recents" and "Favorites" only once per page. generateMenu() is
        // recursive and these loads were executed on every recursion level (once
        // per menu group), multiplying the favorites/tracker queries and the
        // favorite bean loads on every page render.
        // END STIC-Custom
        $recents = array_slice(getUserModuleRecents($current_user->id, $module), 0, 5);
        $favs = array_slice(getUserModuleFavs($current_user->id, $module), 0, 5);

        $html .= '<li class="dropdown">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                    <i class="glyphicon glyphicon-menu-hamburger"></i>
                </a>
                <ul class="dropdown-menu" id="actions-area">


                    <li class="divider"></li>';

        if (!empty($recents)) {
            $html .= '<li class="dropdown-header" id="recents-area">Recientes</li>';
            foreach ($recents as $recent) {
                $text = strlen($recent['item_summary']) > 70 ? $recent['item_summary_short'] : $recent['item_summary'];
                $html .= "<li style='display:flex;justify-content: space-between;'>
                    <a style='width:80%' href='index.php?module=$module&action=DetailView&record={$recent['item_id']}' title='{$recent['item_summary']}'>$text</a>
                    <a style='width:20%' href='index.php?module=$module&action=EditView&record={$recent['item_id']}' title='{$recent['item_summary']}'><i class='glyphicon glyphicon-pencil' aria-hidden='true'></i></a>
                    </li>";

            }
            $html .= '<li class="divider"></li>';
        }
        if (!empty($favs)) {
            $html .= '<li class="dropdown-header" id="recents-area">Favoritos</li>';
            foreach ($favs as $fav) {
                $text = strlen((string) $fav['item_summary']) > 70 ? $fav['item_summary_short'] : $fav['item_summary'];
                $html .= "<li style='display:flex;justify-content: space-between;'>
                    <a style='width:80%' href='index.php?module=$module&action=DetailView&record={$fav['id']}' title='{$fav['item_summary']}'>$text</a>
                    <a style='width:20%' href='index.php?module=$module&action=DetailView&record={$fav['id']}' title='{$fav['item_summary']}'><i class='glyphicon glyphicon-pencil' aria-hidden='true'></i></a>
                    </li>";
            }
            $html .= '<li class="divider"></li>';
        }

        $html .= '</ul></li>';
        $validItemsCount++;
    }

    foreach ($items as $item) {

        $cleanId = preg_replace('/_\d+$/', '', $item['id']);

        // Get the display text for the menu item
        $text = ($app_list_strings['moduleList'][$cleanId] ?? $app_strings[$cleanId] ?? $app_strings[$item['id']] ?? str_replace('_', ' ', $cleanId));

        $hasChildren = isset($item['children']) && is_array($item['children']) && !empty($item['children']);
        $isValidModule = array_key_exists($cleanId, $validTabs);

        // Recursively generate HTML for child items
        $childrenHtml = '';
        if ($hasChildren) {
            $childrenHtml = generateMenu($item['children'], false, $validTabs);
        }

        // Only include valid modules, items with valid children, or items with custom URLs
        if ($isValidModule || !empty($childrenHtml) || !empty($item['url'])) {
            $validItemsCount++;
            $itemHtml = '<li' . ($hasChildren ? ' class="dropdown"' : '') . '>';

            if ($isValidModule) {
                // Generate link for valid modules
                $lowerModule = str_replace('_', '-', strtolower($cleanId));
                $moduleIconName = IconRepository::getIconName($cleanId);
                // Include icon if enabled in configuration
                $iconString = $sugar_config['stic_advanced_menu_icons'] ? "<span class='suitepicon suitepicon-module-{$moduleIconName}'></span>" : '';
                $itemHtml .= "<a href='index.php?module={$cleanId}&action=index'>$iconString $text </a>";
            } elseif (!empty($item['url'])) {
                // Generate external link for items with custom URLs
                $itemHtml .= "<a title='{$item['url']}' target='_blank' href='{$item['url']}'><span class='glyphicon glyphicon-link'></span> $text </a>";
            } elseif ($hasChildren) {
                // Generate dropdown toggle for items with children
                $itemHtml .= "<a href='#' class='no-link'>" . $text . '</a>';
            }

            $itemHtml .= $childrenHtml;
            $itemHtml .= '</li>';
            $html .= $itemHtml;
        }
    }

    // Wrap the menu items in a <ul> if there are valid items or it's the first level
    if ($validItemsCount > 0 || $isFirstLevel) {
        $menuHtml = $isFirstLevel ? '<ul id="stic-menu" class="sm sm-stic">' : '<ul>';
        if ($isFirstLevel) {
            // Add home link at the first level
            $menuHtml .= '<li><a href="index.php?module=Home&action=index" onclick="window.location.href=this.href; return false;"><i class="glyphicon glyphicon-home"></i></a></li>';
        }
        $menuHtml .= $html;

        // Add the "All" menu if it's the first level and enabled in configuration
        if ($isFirstLevel && $sugar_config['stic_advanced_menu_all']) {
            $menuHtml .= '<li class="dropdown">';
            $menuHtml .= "<a href='#' class='no-link'>{$app_strings['LBL_TABGROUP_ALL']} </a>";
            $menuHtml .= '<ul>';
            $menuHtml .= '<li><input type="text" id="search-all" placeholder="' . $app_strings['LBL_SEARCH'] . '"></input></li>';
            foreach ($validTabs as $key => $value) {
                $lowerModule = str_replace('_', '-', strtolower($key));
                $moduleIconName = IconRepository::getIconName($key);
                $iconString = $sugar_config['stic_advanced_menu_icons'] ? "<span class='suitepicon suitepicon-module-{$moduleIconName}'></span>" : '';
                $menuHtml .= "<li><a href='index.php?module={$key}&action=index'> $iconString  $value </a></li>";
            }
            $menuHtml .= '</ul>';
            $menuHtml .= '</li>';
        }

        $menuHtml .= '</ul>';
        return $menuHtml;
    }

    return '';
}

/**
 * Adds text properties to menu items based on their IDs.
 *
 * This function recursively processes an array of menu items, adding a 'text'
 * property to each item based on its 'id'. It uses global string lists to
 * find the appropriate text for each menu item.
 *
 * @param array &$array The array of menu items to process.
 */
function addMenuProperties(&$array, $currentLangStrings = null)
{

    include_once 'modules/MySettings/TabController.php';
    $controller = new TabController();
    $currentTabs = $controller->get_system_tabs();
    global $app_list_strings, $app_strings;

    if (!empty($_REQUEST['lang']) && is_string($_REQUEST['lang'])) {
        $app_strings = return_application_language($_REQUEST['lang']);
    }

    foreach ($array as $key => &$value) {
        if (is_array($value)) {
            if (isset($value['id'])) {
                $cleanValueId = preg_replace('/_\d+$/', '', $value['id']);

                $value['text'] = ($app_list_strings['moduleList'][$cleanValueId] ?? $app_strings[$cleanValueId] ?? $app_strings[$value['id']] ?? str_replace('_', ' ', $cleanValueId));
                // Set disabled property if module is disabled
                if (!in_array($cleanValueId, $currentTabs) && isset($app_list_strings['moduleList'][$cleanValueId])) {
                    $value['disabled'] = true;
                }
                if (empty($value['text'])) {
                    $value['text'] = $app_strings[$cleanValueId];
                }
                if (empty($value['text'])) {
                    $value['text'] = str_replace('_', ' ', $cleanValueId);
                }
            }
            addMenuProperties($value); // Recursively process sub-arrays
        }
    }
}

function getUserModuleRecents($userId, $module)
{
    $tracker = BeanFactory::getBean('Trackers');
    $history = $tracker->get_recently_viewed($userId);

    $history = array_filter($history, function ($item) use ($module) {
        return $item['module_name'] == $module;
    });

    foreach ($history as $key => $row) {
        $history[$key]['item_summary_short'] =
            to_html(getTrackerSubstring($row['item_summary'])); //bug 56373 - need to re-HTML-encode
        $history[$key]['image'] =
        SugarThemeRegistry::current()->getImage(
            $row['module_name'],
            'border="0" align="absmiddle"',
            null,
            null,
            '.gif',
            $row['item_summary']
        );
    }

    return $history;

}
function getUserModuleFavs($userId, $module)
{
    // STIC-Custom 20261218 ESE - Advanced Menu
    // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
    // The old implementation called getCurrentUserSidebarFavorites(), which
    // loads EVERY favorite of the user as a full bean (one retrieve with its
    // related queries and after_retrieve hooks per record), and then filtered
    // by module in PHP. Filter by module and limit in SQL instead: the menu
    // only displays 5 favorites, so at most 5 beans are loaded. The result
    // is cached per request because generateMenu() is recursive.
    // END STIC-Custom
    static $cache = array();

    $cacheKey = $userId . '|' . $module;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $db = DBManagerFactory::getInstance();

    $userIdQuote = $db->quote($userId);
    $moduleQuote = $db->quote($module);
    $query = "SELECT parent_id, parent_type FROM favorites
        WHERE assigned_user_id = '" . $userIdQuote . "'
        AND parent_type = '" . $moduleQuote . "'
        AND deleted = 0
        ORDER BY date_entered DESC";
    $result = $db->limitQuery($query, 0, 5);

    $favs = array();

    $i = 0;
    while ($row = $db->fetchByAssoc($result)) {
        $bean = BeanFactory::getBean($row['parent_type'], $row['parent_id']);
        if ($bean) {
            $favs[$i]['item_summary'] = $bean->name;
            $favs[$i]['item_summary_short'] = to_html(getTrackerSubstring($bean->name));
            $favs[$i]['id'] = $row['parent_id'];
            $favs[$i]['module_name'] = $row['parent_type'];

            // Change since 7.7 side bar icons can exist in images/sidebar.
            $sidebarPath = 'themes/' . SugarThemeRegistry::current() . '/images/sidebar/modules/';
            if (file_exists($sidebarPath)) {
                $favs[$i]['image'] = SugarThemeRegistry::current()->getImage(
                    'sidebar/modules/' . $row['parent_type'],
                    'border="0" align="absmiddle"',
                    null,
                    null,
                    '.gif',
                    $bean->name
                );
            } else {
                $favs[$i]['image'] = SugarThemeRegistry::current()->getImage(
                    $row['parent_type'],
                    'border="0" align="absmiddle"',
                    null,
                    null,
                    '.gif',
                    $bean->name
                );
            }

            ++$i;
        }
    }

    $cache[$cacheKey] = $favs;

    return $favs;
}
