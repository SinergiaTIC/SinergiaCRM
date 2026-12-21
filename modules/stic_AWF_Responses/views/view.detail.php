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
require_once 'include/MVC/View/views/view.detail.php';
require_once 'SticInclude/Views.php';
require_once 'modules/stic_AWF_Forms/core/stic_AWFUtils.php';

class stic_AWF_ResponsesViewDetail extends ViewDetail
{

    public function __construct()
    {
        parent::__construct();

    }

    public function preDisplay()
    {
        parent::preDisplay();

        // Inline legacy rating icons in stored response summaries
        $fields = $this->ss->get_template_vars('fields');
        if (is_array($fields) && !empty($fields['html_summary']['value'])) {
            $summary = html_entity_decode((string)$fields['html_summary']['value'], ENT_QUOTES, 'UTF-8');
            $normalizedSummary = stic_AWFUtils::inlineLegacyRatingIcons($summary);
            if ($normalizedSummary !== $summary) {
                $fields['html_summary']['value'] = htmlspecialchars($normalizedSummary, ENT_QUOTES, 'UTF-8');
                $this->ss->assign('fields', $fields);
            }
        }

        SticViews::preDisplay($this);

        // AWF Summary
        echo "<link rel='stylesheet' href='". getVersionedPath("modules/stic_AWF_Responses/css/stic_awfsummary.css"). "'>";
    }

    public function display()
    {
        parent::display();

        SticViews::display($this);

    }

}
