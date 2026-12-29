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
$dictionary['AOS_PDF_Templates']['fields']['sample']['studio'] = false;

$dictionary['AOS_PDF_Templates']['unified_search_default_enabled'] = false;

// New field for the PDF page background image
$dictionary['AOS_PDF_Templates']['fields']['stic_pdf_background_image_c'] = array(
    'id' => 'AOS_PDF_Templatesstic_pdf_background_image_c',
    'name' => 'stic_pdf_background_image_c',
    'vname' => 'LBL_STIC_PDF_BACKGROUND_IMAGE',
    'custom_module' => 'AOS_PDF_Templates',
    'source' => 'custom_fields',
    'comments' => '',
    'help' => '',
    'type' => 'varchar',
    'len' => '255',
    'size' => '20',
    'required' => 0,
    'audited' => 0,
    'unified_search' => 0,
    'default' => null,
    'no_default' => 0,
    'inline_edit' => 1,
    'importable' => 1,
    'massupdate' => 0,
    'reportable' => 1,
    'duplicate_merge' => 'enabled',
    'duplicate_merge_dom_value' => 1,
    'merge_filter' => 'selected',
    'studio' => 'visible',
    'popupHelp' => 'LBL_STIC_PDF_BACKGROUND_IMAGE_HELP',
);