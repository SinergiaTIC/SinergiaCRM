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
 * Helper for the stic_pdf_background_image_c field of the PDF templates.
 * Kept in its own file (instead of SticGeneratePdfFunctions.php) because that
 * file duplicates the populate_*_lines() functions already declared by the
 * core AOS_PDF_Templates entry points (formLetterPdf.php, generatePdf.php),
 * so it can not be loaded from them.
 */

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * Applies the background image of the PDF template (stic_pdf_background_image_c
 * field) to the PDF engine. TCPDF draws it as background of every page of the
 * document, behind all the content; engines without background support (like
 * the legacy mPDF engine) ignore it. Failures (unreachable image, unsupported
 * format, etc.) are logged and the PDF is generated without the background.
 * @param PDFEngine $pdf PDF engine (already configured)
 * @param AOS_PDF_Templates|null $templateBean PDF template bean
 * @return void
 */
if (!function_exists('stic_apply_template_background_image')) {
    function stic_apply_template_background_image($pdf, $templateBean)
    {
        $backgroundImage = trim((string) ($templateBean->stic_pdf_background_image_c ?? ''));
        if ($backgroundImage === '') {
            return;
        }

        try {
            $pdf->setPageBackgroundImage($backgroundImage);
        } catch (Throwable $e) {
            $GLOBALS['log']->warn('stic_apply_template_background_image - unable to set the page background image: ' . $e->getMessage());
        }
    }
}
