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

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

#[\AllowDynamicProperties]
class stic_Assessments_Scores extends Basic
{
    public $new_schema = true;
    public $module_dir = 'stic_Assessments_Scores';
    public $object_name = 'stic_Assessments_Scores';
    public $table_name = 'stic_assessments_scores';
    public $importable = true;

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
    public $SecurityGroups;

    // Module fields
    public $response_id;
    public $response_name;
    public $score_value;
    public $classification_label;

    // Relationship fields
    public $stic_assessments_stic_assessments_scores;
    public $stic_assessments_stic_assessments_scores_name;
    public $stic_assessments_stic_assessments_scoresstic_assessments_ida;

    public function bean_implements($interface)
    {
        switch ($interface) {
            case 'ACL':
                return true;
        }

        return false;
    }

    /**
     * Builds a descriptive name for the score when it is not provided, with
     * the classification first so the record is identifiable at a glance.
     *
     * @param bool $check_notify
     * @return string|void
     */
    public function save($check_notify = false)
    {
        if (empty($this->name)) {
            global $timedate;

            $prefix = translate('LBL_SCORE_NAME_PREFIX', 'stic_Assessments_Scores');
            $score = ($this->score_value !== null && $this->score_value !== '') ? $this->score_value : '0';
            $label = !empty($this->classification_label) ? $this->classification_label . ' ' : '';
            $date = !empty($timedate) ? $timedate->asUser(new DateTime()) : date('Y-m-d H:i');

            $this->name = $prefix . ': ' . $label . '(' . $score . ') - ' . $date;
        }

        return parent::save($check_notify);
    }
}
