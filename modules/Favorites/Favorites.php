<?php
/**
 *
 * SugarCRM Community Edition is a customer relationship management program developed by
 * SugarCRM, Inc. Copyright (C) 2004-2013 SugarCRM Inc.
 *
 * SuiteCRM is an extension to SugarCRM Community Edition developed by SalesAgility Ltd.
 * Copyright (C) 2011 - 2018 SalesAgility Ltd.
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation with the addition of the following permission added
 * to Section 15 as permitted in Section 7(a): FOR ANY PART OF THE COVERED WORK
 * IN WHICH THE COPYRIGHT IS OWNED BY SUGARCRM, SUGARCRM DISCLAIMS THE WARRANTY
 * OF NON INFRINGEMENT OF THIRD PARTY RIGHTS.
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
 * You can contact SugarCRM, Inc. headquarters at 10050 North Wolfe Road,
 * SW2-130, Cupertino, CA 95014, USA. or at email address contact@sugarcrm.com.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "Powered by
 * SugarCRM" logo and "Supercharged by SuiteCRM" logo. If the display of the logos is not
 * reasonably feasible for technical reasons, the Appropriate Legal Notices must
 * display the words "Powered by SugarCRM" and "Supercharged by SuiteCRM".
 */
#[\AllowDynamicProperties]
class Favorites extends Basic
{
    public $new_schema = true;
    public $module_dir = 'Favorites';
    public $object_name = 'Favorites';
    public $table_name = 'favorites';
    public $importable = false;
    public $tracker_visibility = false;
    public $disable_row_level_security = true;
    public $id;
    public $name;
    public $date_entered;
    public $date_modified;
    public $modified_user_id;
    public $modified_by_name;
    public $created_by;
    public $created_by_name;
    public $description;
    public $deleted;
    public $created_by_link;
    public $modified_user_link;
    public $assigned_user_id;
    public $assigned_user_name;
    public $assigned_user_link;
    public $parent_id;
    public $parent_type;

    /**
     * @param $id
     * @return bool
     */
    public function deleteFavorite($id)
    {
        if ($id) {
            $favorite_record = BeanFactory::getBean('Favorites', $id);
            $favorite_record->deleted = 1;
            $favorite_record->save();

            return true;
        } else {
            return false;
        }
    }

    /**
     * @param $module
     * @param $record_id
     * @return array
     */
    public function getFavoriteID($module, $record_id)
    {
        global $current_user;
        $db = DBManagerFactory::getInstance();

        $recordIdQuote = $db->quote($record_id);
        $moduleQuote = $db->quote($module);
        $currentUserIdQuote = $db->quote($current_user->id);

        $query = "SELECT id FROM favorites WHERE parent_id= '" . $recordIdQuote .
                "' AND parent_type = '" . $moduleQuote . "' AND assigned_user_id = '" .
                $currentUserIdQuote . "' AND deleted = 0 ORDER BY date_entered DESC";

        return $db->getOne($query);
    }

    /**
     * @param string $id
     * @return array
     */
    public function getCurrentUserSidebarFavorites($id = null)
    {
        global $current_user;
        $db = DBManagerFactory::getInstance();

        // STIC-Custom 20261218 ESE - Menu and sidebar performance
        // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
        // The header advanced menu and the sidebar call this method several
        // times per page. Cache the result per request and user, and resolve
        // the display names with lightweight grouped queries (see
        // sticBuildSidebarFavorites) instead of one full bean retrieve per
        // favorite: each retrieve triggers several related queries and the
        // after_retrieve hooks, so users with many favorites could pay
        // seconds of extra load time on every page.
        static $sticSidebarFavoritesCache = array();
        // END STIC-Custom

        $return_array = array();

        $currentUserIdQuote = $db->quote($current_user->id);
        if ($id) {
            $idQuote = $db->quote($id);
            $query = "SELECT parent_id, parent_type FROM favorites WHERE assigned_user_id = '" .
                    $currentUserIdQuote . "' AND parent_id = '" . $idQuote .
                    "' AND deleted = 0 ORDER BY date_entered DESC";
        } else {
            // STIC-Custom 20261218 ESE - Menu and sidebar performance
            // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
            if (isset($sticSidebarFavoritesCache[$current_user->id])) {
                return $sticSidebarFavoritesCache[$current_user->id];
            }
            // END STIC-Custom
            $query = "SELECT parent_id, parent_type FROM favorites WHERE assigned_user_id = '" .
                    $currentUserIdQuote . "' AND deleted = 0 ORDER BY date_entered DESC";
        }

        $result = $db->query($query);

        // STIC-Custom 20261218 ESE - Menu and sidebar performance
        // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
        // Bulk resolution for the full list (sidebar, menu and API). The
        // single-record path ($id set) keeps the original behavior below.
        if (empty($id)) {
            $return_array = self::sticBuildSidebarFavorites($result, $db);
            $sticSidebarFavoritesCache[$current_user->id] = $return_array;

            return $return_array;
        }
        // END STIC-Custom

        $i = 0;
        while ($row = $db->fetchByAssoc($result)) {
            $bean = BeanFactory::getBean($row['parent_type'], $row['parent_id']);
            if ($bean) {
                $return_array[$i]['item_summary'] = $bean->name;
                $return_array[$i]['item_summary_short'] = to_html(getTrackerSubstring($bean->name));
                $return_array[$i]['id'] = $row['parent_id'];
                $return_array[$i]['module_name'] = $row['parent_type'];

                // Change since 7.7 side bar icons can exist in images/sidebar.
                $sidebarPath = 'themes/' . SugarThemeRegistry::current() . '/images/sidebar/modules/';
                if (file_exists($sidebarPath)) {
                    $return_array[$i]['image'] = SugarThemeRegistry::current()->getImage('sidebar/modules/' . $row['parent_type'], 'border="0" align="absmiddle"', null, null, '.gif', $bean->name);
                } else {
                    $return_array[$i]['image'] = SugarThemeRegistry::current()->getImage($row['parent_type'], 'border="0" align="absmiddle"', null, null, '.gif', $bean->name);
                }

                ++$i;
            }
        }

        return $return_array;
    }

    // STIC-Custom 20261218 ESE - Menu and sidebar performance
    // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
    // Helper for getCurrentUserSidebarFavorites: builds the sidebar favorites
    // array resolving the display names in bulk per parent type, instead of
    // one full bean retrieve per favorite.
    /**
     * @param resource $result favorites query result (parent_id, parent_type)
     * @param object $db database manager
     * @return array same structure as getCurrentUserSidebarFavorites
     */
    private static function sticBuildSidebarFavorites($result, $db)
    {
        global $locale;

        $rows = array();
        while ($row = $db->fetchByAssoc($result)) {
            $rows[] = $row;
        }

        // Group the favorite ids by parent type, keeping the query order
        $idsByType = array();
        foreach ($rows as $row) {
            $idsByType[$row['parent_type']][] = $row['parent_id'];
        }

        // Resolve the display names per parent type
        $namesByType = array();
        foreach (array_keys($idsByType) as $parentType) {
            $namesByType[$parentType] = self::sticResolveFavoriteNames($parentType, $idsByType[$parentType]);
        }

        // Build the response keeping the favorites order and the same keys as
        // the original implementation. Favorites whose record is deleted or
        // missing are skipped, as the original implementation does.
        $return_array = array();
        $i = 0;
        foreach ($rows as $row) {
            $parentType = $row['parent_type'];
            $parentId = $row['parent_id'];
            if (!isset($namesByType[$parentType][$parentId])) {
                continue;
            }

            $name = $namesByType[$parentType][$parentId];

            $return_array[$i]['item_summary'] = $name;
            $return_array[$i]['item_summary_short'] = to_html(getTrackerSubstring($name));
            $return_array[$i]['id'] = $parentId;
            $return_array[$i]['module_name'] = $parentType;

            // Change since 7.7 side bar icons can exist in images/sidebar.
            $sidebarPath = 'themes/' . SugarThemeRegistry::current() . '/images/sidebar/modules/';
            if (file_exists($sidebarPath)) {
                $return_array[$i]['image'] = SugarThemeRegistry::current()->getImage('sidebar/modules/' . $parentType, 'border="0" align="absmiddle"', null, null, '.gif', $name);
            } else {
                $return_array[$i]['image'] = SugarThemeRegistry::current()->getImage($parentType, 'border="0" align="absmiddle"', null, null, '.gif', $name);
            }

            ++$i;
        }

        return $return_array;
    }

    // STIC-Custom 20261218 ESE - Menu and sidebar performance
    // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
    // Resolves the display names of a set of records of one module type with
    // lightweight grouped queries whenever it can be done with guaranteed
    // equivalence with the original per-record bean load, falling back to it
    // otherwise.
    /**
     * @param string $parentType module name of the favorites
     * @param array $ids record ids
     * @return array id => name. Records that are deleted or missing are not
     *               returned, matching the original behavior.
     */
    private static function sticResolveFavoriteNames($parentType, $ids)
    {
        global $locale;

        $db = DBManagerFactory::getInstance();

        $seed = BeanFactory::newBean($parentType);
        if (!$seed) {
            // Module not loadable: the original implementation skips these favorites too
            return array();
        }

        // Contacts names are built exactly as
        // modules/Contacts/Contact.php::fill_in_additional_detail_fields does:
        // $locale->getLocaleFormattedName($this->first_name, $this->last_name)
        if ($parentType === 'Contacts') {
            $names = array();
            $query = 'SELECT id, first_name, last_name FROM ' . $seed->table_name .
                    ' WHERE deleted = 0 AND id IN (' . self::sticQuotedIdList($ids) . ')';
            $result = $db->query($query);
            if ($result) {
                while ($row = $db->fetchByAssoc($result)) {
                    $names[$row['id']] = $locale->getLocaleFormattedName($row['first_name'], $row['last_name']);
                }
                return $names;
            }
            return self::sticResolveFavoriteNamesFromBeans($parentType, $ids);
        }

        // Modules with a regular name column: resolve the name directly
        if (isset($seed->field_defs['name'])) {
            $nameDef = $seed->field_defs['name'];
            if (empty($nameDef['db_concat_fields']) &&
                (empty($nameDef['source']) || $nameDef['source'] === 'db')
            ) {
                $names = array();
                $query = 'SELECT id, name FROM ' . $seed->table_name .
                        ' WHERE deleted = 0 AND id IN (' . self::sticQuotedIdList($ids) . ')';
                $result = $db->query($query);
                if ($result) {
                    while ($row = $db->fetchByAssoc($result)) {
                        $names[$row['id']] = $row['name'];
                    }
                    return $names;
                }
                return self::sticResolveFavoriteNamesFromBeans($parentType, $ids);
            }
        }

        // Any other case (non-db or concatenated names, Users locale
        // formatting, etc.): fall back to the original per-record bean load
        return self::sticResolveFavoriteNamesFromBeans($parentType, $ids);
    }

    // STIC-Custom 20261218 ESE - Menu and sidebar performance
    // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
    // Fallback name resolution: loads each record as a full bean, exactly as
    // the original implementation does.
    /**
     * @param string $parentType module name of the favorites
     * @param array $ids record ids
     * @return array id => name
     */
    private static function sticResolveFavoriteNamesFromBeans($parentType, $ids)
    {
        $names = array();
        foreach ($ids as $id) {
            $bean = BeanFactory::getBean($parentType, $id);
            if ($bean) {
                $names[$id] = $bean->name;
            }
        }

        return $names;
    }

    // STIC-Custom 20261218 ESE - Menu and sidebar performance
    // https://github.com/SinergiaTIC/SinergiaCRM/issues/1664
    // Builds a quoted, comma separated id list for IN () clauses
    /**
     * @param array $ids record ids
     * @return string
     */
    private static function sticQuotedIdList($ids)
    {
        $db = DBManagerFactory::getInstance();

        $quoted = array();
        foreach ($ids as $id) {
            $quoted[] = "'" . $db->quote($id) . "'";
        }

        return implode(',', $quoted);
    }
    // END STIC-Custom

    /**
     * @parm string $module
     * @return array Representing an array of \SuiteCRM\API\JsonApi\Resource\Resource
     */
    public function getCurrentUserFavoritesForModule($module)
    {
        $db = DBManagerFactory::getInstance();
        global $current_user;
        global $moduleList;

        if (empty($module)) {
            throw new \SuiteCRM\Exception\Exception(
                '[Favorites] [module not specified]',
                \SuiteCRM\Enumerator\ExceptionCode::APPLICATION_UNHANDLED_BEHAVIOUR
            );
        }

        if (in_array($module, $moduleList) === false) {
            throw new \SuiteCRM\Exception\Exception(
                '[Favorites] [module not found] ' . $module,
                \SuiteCRM\Enumerator\ExceptionCode::APPLICTAION_MODULE_NOT_FOUND
            );
        }

        $response = array();

        $currentUserIdQuote = $db->quote($current_user->id);
        $moduleQuote = $db->quote($module);
        $dbResult = $db->query(
            "SELECT parent_id, parent_type FROM favorites " .
            " WHERE assigned_user_id = '" . $currentUserIdQuote . "'" .
            " AND deleted = 0 " .
            " AND parent_type = '" . $moduleQuote . "'" .
            " ORDER BY date_entered DESC "
        );

        while ($row = $db->fetchByAssoc($dbResult)) {
            /** @var \SugarBean $sugarBean */
            $sugarBean = BeanFactory::getBean($row['parent_type'], $row['parent_id']);
            if ($sugarBean !== false) {
                $response[] = array(
                    'id' => $sugarBean->id,
                    'type' => $sugarBean->module_name,
                    'attributes' => array(
                        'name' => $sugarBean->name
                    )
                );
            }
        }

        return $response;
    }

    public function save($notify = false)
    {
        global $current_user;

        if (empty($this->assigned_user_id)) {
            $this->assigned_user_id = $current_user->id;
        }
        parent::save($notify);
    }
    /**
     * @param string $interface
     * @return bool
     */
    public function bean_implements($interface)
    {
        switch ($interface) {
            case 'ACL':
                return false;
            default:
                return false;
        }
    }
}
