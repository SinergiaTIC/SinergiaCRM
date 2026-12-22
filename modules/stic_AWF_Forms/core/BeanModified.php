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

enum BeanModificationType: string {
    case CREATED  = 'created';
    case UPDATED  = 'updated';
    case UPDATED_FILLED = 'updated_filled';
    case ENRICHED = 'enriched';
    case SKIPPED  = 'skipped';
    case METADATA = 'metadata';
    case UNCHANGED = 'unchanged';
}

/**
 * Class to represent a Bean modified by an action
 */
class BeanModified extends BeanReference {
    public BeanModificationType $modificationType;

    /** @var FieldModification[] */
    public array $submittedData;

    /**
     * Instance addressing of the modification: null for scalar flows or a
     * colon-separated index vector such as "i:j:k".
     * One stic_AWF_Links record is generated per (beanId, instanceIndex).
     */
    public ?string $instanceIndex = null;

    /** BeanModified constructor
     * @param string $id The modified bean ID
     * @param string $module The modified bean module
     * @param BeanModificationType $modificationType The modification type
     * @param array<string, FieldModification> $submittedData The data that was applied
     * @param ?string $instanceIndex Instance index vector, or null for scalar
    */
    public function __construct(string $id, string $module, BeanModificationType $modificationType, array $submittedData = [], ?string $instanceIndex = null) {
        parent::__construct($module, $id);
        $this->modificationType = $modificationType;
        $this->submittedData = $submittedData;
        $this->instanceIndex = $instanceIndex;
    }
}
