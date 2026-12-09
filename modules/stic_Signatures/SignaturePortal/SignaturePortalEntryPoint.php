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
 * Entry point for handling signature-related actions and displaying the signature portal.
 * This script processes various actions such as saving signatures, resending OTP codes,
 * sending signed PDFs via email, accepting documents, and downloading signed PDFs.
 * If no specific action is provided, it displays the signature portal view.
 */

global $current_user;

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * Validates and returns a safe return URL for the signature portal.
 *
 * @param string $rawUrl The raw return URL to validate.
 * @return ?string A safe return URL if valid, or null if invalid.
 */
function sticGetSafePortalReturnUrl($rawUrl): ?string
{
    global $sugar_config;

    if (!is_string($rawUrl) || trim($rawUrl) === '') {
        return null;
    }
    $rawUrl = trim($rawUrl);
    $siteUrl = rtrim($sugar_config['site_url'] ?? '', '/');

    if (str_starts_with($rawUrl, 'index.php') ||
        (str_starts_with($rawUrl, '/') && !str_starts_with($rawUrl, '//')) ||
        ($siteUrl !== '' && str_starts_with($rawUrl, $siteUrl))) {
        return $rawUrl;
    }

    return null;
}

// If signatureId and targetId are provided, retrieve the corresponding signerId and redirect
if (
    isset($_REQUEST['signatureId'])
    && is_string($_REQUEST['signatureId'])
    && isset($_REQUEST['targetId'])
    && is_string($_REQUEST['targetId'])
) {

    $safeReturnUrl = sticGetSafePortalReturnUrl($_REQUEST['returnUrl'] ?? '');
    $signatureBean = BeanFactory::getBean('stic_Signatures', $_REQUEST['signatureId']);
    if (empty($signatureBean)) {
        $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . "Signature with ID {$_REQUEST['signatureId']} not found");
        if ($safeReturnUrl !== null) {
            header('Location: ' . $safeReturnUrl);
            exit;
        }
        sugar_die('Signature not found');
    }
     $userOrContactsTargets = $signatureBean->get_linked_beans('stic_signatures_stic_signers', 'stic_Signers', '', 0, 0, 0, " (parent_id = '{$_REQUEST['targetId']}' OR record_id = '{$_REQUEST['targetId']}') ");

     // Redirect to the signature portal with the signerId parameter
     $redirectUrl = 'index.php?entryPoint=sticSign&signerId=' . $userOrContactsTargets[0]->id;
     if ($safeReturnUrl !== null) {
        $redirectUrl .= '&returnUrl=' . urlencode($safeReturnUrl);
     }
     Header('Location: ' . $redirectUrl);
     die();

}

// Validate the presence and type of signerId parameter
if (empty($_REQUEST['signerId'])
    || !is_string($_REQUEST['signerId'])

) {
    $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . 'Invalid or missing signerId');
    sugar_die('Not A Valid Entry Point');
}

global $sugar_config;
$safeReturnUrl = sticGetSafePortalReturnUrl($_REQUEST['returnUrl'] ?? '');

// Retrieve the signer bean using the provided signerId
if (!empty($_REQUEST['signatureAction'])) {

    require_once 'modules/stic_Signatures/SignaturePortal/SignaturePortalUtils.php';

    // Handle different actions based on the 'signatureAction' parameter
    switch ($_REQUEST['signatureAction']) {

        case 'saveSignature':
            // Save the signature data for the specified signer (canvas mode: the signing event)
            if (!empty($_REQUEST['signerId']) && !empty($_REQUEST['signatureData'])) {
                $result = stic_SignaturePortalUtils::saveSignature($_REQUEST);
            } else {
                $result = [
                    'success' => false,
                    'message' => 'No data provided',
                ];
            }

            if ($safeReturnUrl !== null && !empty($result['success'])) {
                $result['redirectUrl'] = $safeReturnUrl;
            }
            ob_clean();
            echo json_encode($result);
            die();
            break;

        case 'sendOtpCode':
            // Resend the OTP code to the signer
            $method = $_REQUEST['method'] ?? 'email';
            $signerId = $_REQUEST['signerId'] ?? '';
            $signerBean = BeanFactory::getBean('stic_Signers', $signerId);
            $result = stic_SignaturePortalUtils::sendOtpToSigner($signerBean, $method, true);
            ob_clean();
            echo json_encode($result);
            die();
            break;
        case 'sendSignedPdfByEmail':
            // Send the signed PDF to the signer via email
            $signerId = $_REQUEST['signerId'] ?? '';
            $result = stic_SignaturePortalUtils::sendSignedPdfByEmail($signerId);
            ob_clean();
            echo json_encode($result);
            die();
            break;
        case 'acceptDocument':
            // Accept the document
            if (!empty($_REQUEST['signerId'])) {
                $result = stic_SignaturePortalUtils::acceptDocument($_REQUEST);
            } else {
                $result = [
                    'success' => false,
                    'message' => 'No data provided',
                ];
            }

            if ($safeReturnUrl !== null && !empty($result['success'])) {
                $result['redirectUrl'] = $safeReturnUrl;
            }
            ob_clean();
            echo json_encode($result);
            die();
            break;
        case 'downloadSignedPdf':
            // Download the signed PDF for the specified signer
            $signerId = $_REQUEST['signerId'];
            $signerBean = BeanFactory::getBean('stic_Signers', $signerId);
            if (!$signerBean) {
                $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . "Signer with ID $signerId not found");
                sugar_die('Signer not found');
            }

            // Construct the filename using the signer's ID
            $fileName = "{$signerId}_signed.pdf";
            $filePath = $sugar_config['upload_dir'] . $fileName;

            // Check if the file exists and is readable
            if (!file_exists($filePath) || !is_readable($filePath)) {
                sugar_die('File not found or is not accessible.');
            }

            require_once 'modules/stic_Signature_Log/Utils.php';

            // Log the download action only if accessed from the portal (not internal CRM links)
            if($_REQUEST['from_portal'] ?? 0 == 1)
            {
                stic_SignatureLogUtils::logSignatureAction('SIGNED_PDF_DOWNLOADED', $signerBean->id, 'SIGNER', "Signed PDF downloaded for signer {$signerBean->name} (ID: {$signerBean->name})");
            }

            require_once 'modules/stic_Signers/Utils.php';
            $nameForDownload = Stic_SignersUtils::getDocumentName($signerBean);

            // Set headers for file download
            header('Content-Description: File Transfer');
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $nameForDownload . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));

            // Clear output buffer and read the file
            ob_clean();
            flush();
            readfile($filePath);
            exit;
            break;
        default:
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ': ' . 'Unknown action ' . $_REQUEST['action']);
            sugar_die('Unknown action');
    }
} else {
    // If returnUrl has a value and the document can no longer be signed (it's already signed, it's unnecessary, 
    // or the signing process is closed/expired), redirect to returnUrl for the origin to resolve the state.
    if ($safeReturnUrl !== null) {
        require_once 'SticInclude/Utils.php';
        require_once 'modules/stic_Signers/Utils.php';

        $signerBean = BeanFactory::getBean('stic_Signers', $_REQUEST['signerId']);
        $signatureBean = $signerBean ? SticUtils::getRelatedBeanObject($signerBean, 'stic_signatures_stic_signers') : null;

        $cannotSignInPortal = !$signerBean || empty($signerBean->id) || 
                              !$signatureBean || empty($signatureBean->id) || 
                              in_array($signerBean->status ?? '', ['signed', 'unnecessary'], true) || 
                              !in_array($signatureBean->status ?? '', ['open', 'permanent'], true) || 
                              stic_SignersUtils::checkExpiredStatus($signatureBean) || 
                              !stic_SignersUtils::checkActivatedStatus($signatureBean);

        if ($cannotSignInPortal) {
            header('Location: ' . $safeReturnUrl);
            exit;
        }
    }

    // Include necessary files to load the view class
    require_once 'include/MVC/View/SugarView.php';
    require_once 'modules/stic_Signatures/views/view.signatureportal.php'; // Ensure this path is correct

    // Initialize an instance of the view class
    $view = new stic_SignaturePortal();

    // Call the display() method of the view
    $view->display();
}
// Terminate script execution to ensure no additional SuiteCRM framework elements are loaded
sugar_die('');


