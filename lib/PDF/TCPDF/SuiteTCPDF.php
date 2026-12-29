<?php
/**
 * SuiteCRM is a customer relationship management program developed by SalesAgility Ltd.
 * Copyright (C) 2021 SalesAgility Ltd.
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation with the addition of the following permission added
 * to Section 15 as permitted in Section 7(a): FOR ANY PART OF THE COVERED WORK
 * IN WHICH THE COPYRIGHT IS OWNED BY SALESAGILITY, SALESAGILITY DISCLAIMS THE
 * WARRANTY OF NON INFRINGEMENT OF THIRD PARTY RIGHTS.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Affero General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License
 * version 3, these Appropriate Legal Notices must retain the display of the
 * "Supercharged by SuiteCRM" logo. If the display of the logos is not reasonably
 * feasible for technical reasons, the Appropriate Legal Notices must display
 * the words "Supercharged by SuiteCRM".
 */

namespace SuiteCRM\PDF\TCPDF;

use TCPDF;

#[\AllowDynamicProperties]
class SuiteTCPDF extends TCPDF
{
    protected $htmlHeader;

    protected $htmlFooter;

    // STIC-Custom 20261229 ART - Draw the template background image behind the page content
    // https://github.com/SinergiaTIC/SinergiaCRM/pull/1691
    /**
     * @var string|null URL or path of the image used as page background (emulates
     * the CSS background-image of the PDF template with background-size: cover)
     */
    protected $pageBackgroundImage = null;

    /**
     * Sets the image drawn as background of every page of the document
     * @param string|null $pageBackgroundImage Image URL or path
     * @return void
     */
    public function setPageBackgroundImage(?string $pageBackgroundImage): void
    {
        $this->pageBackgroundImage = $pageBackgroundImage;
    }

    /**
     * Gets the image drawn as background of every page of the document
     * @return string|null
     */
    public function getPageBackgroundImage(): ?string
    {
        return $this->pageBackgroundImage;
    }
    // END STIC-Custom

    /**
     * @return string
     */
    public function getHtmlHeader(): string
    {
        return $this->htmlHeader;
    }

    /**
     * @param string $htmlHeader
     */
    public function setHtmlHeader($htmlHeader): void
    {
        // STIC-Custom 20260421 ART - Allow to use {PAGENO} variable in the header
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/1066
        $htmlHeader = str_replace('{PAGENO}', $this->getAliasNumPage(), $htmlHeader);

        $htmlHeader = preg_replace_callback(
            '/{DATE\s+(.*?)}/',
            static function ($matches) {
                return date($matches[1]);
            },
            $htmlHeader
        );
        // END STIC-Custom
        $this->htmlHeader = $htmlHeader;
    }

    /**
     * @return string
     */
    public function getHtmlFooter(): string
    {
        return $this->htmlFooter;
    }

    /**
     * @param string $htmlFooter
     */
    public function setHtmlFooter($htmlFooter): void
    {
        $htmlFooter = str_replace('{PAGENO}', $this->getAliasNumPage(), $htmlFooter);

        $htmlFooter = preg_replace_callback(
            '/{DATE\s+(.*?)}/',
            static function ($matches) {
                return date($matches[1]);
            },
            $htmlFooter
        );

        $this->htmlFooter = $htmlFooter;
    }


    public function Header(): void
    {
        // STIC-Custom 20261229 ART - Draw the template background image behind the page content
        // https://github.com/SinergiaTIC/SinergiaCRM/pull/1691
        // The image is drawn inside Header(), which is executed at the beginning
        // of every page, so it stays behind the header and the body content
        $this->drawPageBackgroundImage();
        // END STIC-Custom
        $this->writeHTMLCell(0, 0, '', '', $this->getHtmlHeader());
    }

    public function Footer(): void
    {
        $this->writeHTMLCell(0, 0, '', '', $this->getHtmlFooter());
    }

    // STIC-Custom 20261229 ART - Draw the template background image behind the page content
    // https://github.com/SinergiaTIC/SinergiaCRM/pull/1691

    /**
     * Draws the page background image behind all the content of the page.
     * Emulates the CSS background-size: cover keeping the image aspect ratio and
     * cropping (clipping) the excess. Skipped safely if the image can not be loaded.
     * @return void
     */
    protected function drawPageBackgroundImage(): void
    {
        if (empty($this->pageBackgroundImage)) {
            return;
        }

        $pageWidth = $this->getPageWidth();
        $pageHeight = $this->getPageHeight();

        // Default: stretch the image to the whole page
        $imageX = 0;
        $imageY = 0;
        $imageWidth = $pageWidth;
        $imageHeight = $pageHeight;

        // Keep the aspect ratio and center the image inside the page, emulating
        // background-size: cover (the excess is clipped by the page boundaries)
        $dimensions = @getimagesize($this->pageBackgroundImage);
        if (is_array($dimensions) && $dimensions[0] > 0 && $dimensions[1] > 0) {
            $scale = max($pageWidth / $dimensions[0], $pageHeight / $dimensions[1]);
            $imageWidth = $dimensions[0] * $scale;
            $imageHeight = $dimensions[1] * $scale;
            $imageX = ($pageWidth - $imageWidth) / 2;
            $imageY = ($pageHeight - $imageHeight) / 2;
        }

        // Drawn at the beginning of the page content, so it stays behind everything.
        // The automatic page break is temporarily disabled: TCPDF (fitBlock())
        // shrinks any image taller than the printable area to fit it, which
        // turns the cover crop into a contain fit leaving white margins. With
        // the page break disabled the image keeps its cover size and the excess
        // is clipped by the page boundaries. The break state is restored after
        // drawing, and checkPageBreak() can not add pages from the header anyway.
        $autoPageBreak = $this->getAutoPageBreak();
        $breakMargin = $this->getBreakMargin();
        $this->SetAutoPageBreak(false);
        try {
            $this->Image(
                $this->pageBackgroundImage,
                $imageX,
                $imageY,
                $imageWidth,
                $imageHeight,
                '',
                '',
                '',
                false,
                300,
                '',
                false,
                false,
                0,
                false,
                false,
                false
            );
        } catch (\Throwable $e) {
            // The PDF is generated without the background if the image can not
            // be loaded (unreachable URL, unsupported format, etc.)
            \LoggerManager::getLogger()->warn(
                'SuiteTCPDF - unable to draw the page background image: ' . $e->getMessage()
            );
        } finally {
            $this->SetAutoPageBreak($autoPageBreak, $breakMargin);
        }
    }
    // END STIC-Custom

}
