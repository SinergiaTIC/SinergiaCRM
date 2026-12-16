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
 * Utilities to manage the user lockout state
 *
 * Lockout state is stored in users_cstm fields so it can be filtered in the
 * Users list. The state is written in two ways depending on the context:
 * - Direct database access, used when the change happens outside a save cycle
 *   (login flow, unlock actions, detail view...). It preserves other users'
 *   preferences and avoids triggering user save hooks.
 * - Setting the fields on the bean, used when the change happens inside a save
 *   cycle (e.g. in a save logic hook), so the user save itself persists the
 *   values. Writing the database directly inside a save cycle would not work:
 *   the user save always writes all custom fields back to users_cstm from the
 *   bean values, which would overwrite the direct update.
 */
class SticUserLockoutUtils
{
    /**
     * Locks a user account: sets the locked flag, the lockout time and the number
     * of failed logins that caused the lockout
     *
     * @param string $userId User id
     * @param int $failedLogins Number of failed logins at the moment of the lockout
     * @return void
     */
    public static function lockUser($userId, $failedLogins)
    {
        $userId = trim((string) $userId);
        if ($userId === '') {
            return;
        }
        self::saveLockoutFields($userId, array(
            'user_locked_out_c' => 1,
            'user_locked_out_time_c' => time(),
            'user_loginfailed_c' => (int) $failedLogins,
        ));
    }

    /**
     * Unlocks a user account: clears the locked flag, the lockout time and the
     * failed logins counter, and removes the legacy lockout preferences
     *
     * @param string $userId User id
     * @return void
     */
    public static function unlockUser($userId)
    {
        $userId = trim((string) $userId);
        if ($userId === '') {
            return;
        }
        self::saveLockoutFields($userId, array(
            'user_locked_out_c' => 0,
            'user_locked_out_time_c' => 0,
            'user_loginfailed_c' => 0,
        ));
        self::clearLegacyPreferences($userId);
    }

    /**
     * Clears the lockout state of a user by setting the fields on the bean
     * instead of writing them directly to the database. It must be used when
     * the change is made inside a save cycle (e.g. in a save logic hook): the
     * user save then persists the cleared values, whereas a direct database
     * update would be overwritten by the save, which writes all custom fields
     * back to users_cstm from the bean values
     *
     * @param User $bean User bean that is being saved
     * @return void
     */
    public static function clearLockoutFieldsOnBean($bean)
    {
        $bean->user_locked_out_c = 0;
        $bean->user_locked_out_time_c = 0;
        $bean->user_loginfailed_c = 0;
    }

    /**
     * Sets the number of failed logins of a user
     *
     * @param string $userId User id
     * @param int $count Number of consecutive failed logins
     * @return void
     */
    public static function setFailedLogins($userId, $count)
    {
        $userId = trim((string) $userId);
        if ($userId === '') {
            return;
        }
        self::saveLockoutFields($userId, array(
            'user_loginfailed_c' => (int) $count,
        ));
    }

    /**
     * Returns the number of locked users
     *
     * @return int Number of users with the locked flag set
     */
    public static function countLockedUsers()
    {
        $db = DBManagerFactory::getInstance();
        $result = $db->query("SELECT COUNT(*) AS total FROM users_cstm WHERE user_locked_out_c = 1");
        $row = $db->fetchByAssoc($result);
        return $row ? (int) $row['total'] : 0;
    }

    /**
     * Returns the number of consecutive failed logins of a user, read directly
     * from the database. It must be used instead of the bean property whenever
     * the state may have been changed through SticUserLockoutUtils in the same
     * request, because the bean does not reload its custom field values
     *
     * @param string $userId User id
     * @return int Number of consecutive failed logins
     */
    public static function getFailedLogins($userId)
    {
        $db = DBManagerFactory::getInstance();
        $result = $db->query(
            "SELECT user_loginfailed_c FROM users_cstm WHERE id_c = '" . $db->quote((string) $userId) . "'"
        );
        $row = $db->fetchByAssoc($result);
        return $row ? (int) $row['user_loginfailed_c'] : 0;
    }

    /**
     * Saves the given lockout fields of a user directly in users_cstm.
     * If the user has no custom fields row yet, it is created
     *
     * @param string $userId User id
     * @param array $values Array of field name => value
     * @return void
     */
    protected static function saveLockoutFields($userId, array $values)
    {
        $db = DBManagerFactory::getInstance();
        $userId = $db->quote($userId);

        $setParts = array();
        foreach ($values as $field => $value) {
            $setParts[] = $field . " = '" . $db->quote((string) $value) . "'";
        }
        $setSql = implode(', ', $setParts);

        $result = $db->query("UPDATE users_cstm SET $setSql WHERE id_c = '{$userId}'");
        if ($db->getAffectedRowCount($result) === 0) {
            // The user has no custom fields row yet: create it
            $rowResult = $db->query("SELECT id_c FROM users_cstm WHERE id_c = '{$userId}'");
            if (!$db->fetchByAssoc($rowResult)) {
                $columns = array('id_c');
                $quotedValues = array("'" . $userId . "'");
                foreach ($values as $field => $value) {
                    $columns[] = $field;
                    $quotedValues[] = "'" . $db->quote((string) $value) . "'";
                }
                $db->query(
                    "INSERT INTO users_cstm (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $quotedValues) . ")"
                );
            }
        }
    }

    /**
     * Removes the legacy lockout keys from the 'global' preferences of a user
     * directly in the database, preserving the rest of their preferences
     *
     * These keys stored the lockout state before it was moved to real fields, so
     * they are removed when the state changes to clean up any leftover from
     * previous versions
     *
     * The bean preference API must not be used for a user other than the current
     * one: their preferences are not loaded into the session, so saving would
     * overwrite the whole preferences set with only the modified keys
     *
     * @param string $userId
     * @return void
     */
    public static function clearLegacyPreferences($userId)
    {
        $db = DBManagerFactory::getInstance();
        $userId = $db->quote($userId);

        $result = $db->query("SELECT contents FROM user_preferences WHERE assigned_user_id = '{$userId}' AND category = 'global' AND deleted = 0");
        $row = $db->fetchByAssoc($result);
        if (!$row || empty($row['contents'])) {
            return;
        }

        $prefs = unserialize(base64_decode($row['contents']));
        if (!is_array($prefs)) {
            return;
        }

        $legacyKeys = array('user_locked_out', 'user_locked_out_time', 'lockout', 'loginfailed');
        $found = false;
        foreach ($legacyKeys as $key) {
            if (isset($prefs[$key])) {
                unset($prefs[$key]);
                $found = true;
            }
        }
        if (!$found) {
            return;
        }

        $encoded = $db->quote(base64_encode(serialize($prefs)));
        $db->query("UPDATE user_preferences SET contents = '{$encoded}' WHERE assigned_user_id = '{$userId}' AND category = 'global' AND deleted = 0");
    }
}
