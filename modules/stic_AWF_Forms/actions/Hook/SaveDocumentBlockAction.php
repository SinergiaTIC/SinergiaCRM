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

include_once "modules/stic_AWF_Forms/actions/coreActions.php";

/**
 * SaveDocumentBlockAction
 *
 * Action that processes a Document Data Block: creates a Document record,
 * updates the auto-generated DocumentRevision with actual file data,
 * moves the uploaded file to upload://{revisionId}, and binds the
 * Document to the Response via the stic_awf_responses_documents relationship.
 */
class SaveDocumentBlockAction extends HookDataBlockActionDefinition {
    public function __construct() {
        $this->isActive = true;
        $this->isUserSelectable = false;
        $this->isAutomatic = true;
        $this->category = 'data';
        $this->baseLabel = 'LBL_SAVE_DOCUMENT_BLOCK_ACTION';
    }

    public function executeWithBlock(ExecutionContext $context, FormAction $actionConfig, DataBlockResolved $block): ActionResult
    {
        if (!$block->dataBlock->is_document_block) {
            return new ActionResult(ResultStatus::SKIPPED, $actionConfig, $this->translateMsg('NOT_DOCUMENT_BLOCK'));
        }

        $fileField = $block->dataBlock->fields['file'] ?? null;
        if (!$fileField) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, $this->translateMsg('NO_FILE_FIELD'));
        }

        // The file key: the flat per-instance key or the plain PHP key for scalar blocks 
        $loopIndexes = $block->getLoopIndexes();
        $fileKey = $loopIndexes !== [] ? $fileField->getFileKeyForIndexes($loopIndexes) : $fileField->getPhpKey();
        $fileInfo = $context->uploadedFiles[$fileKey] ?? null;

        // The file field is always required for Document blocks: without a file
        // no DocumentRevision can be created, so a missing file is always an error.
        if (!$fileInfo || $fileInfo['error'] !== UPLOAD_ERR_OK) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, $this->translateMsg('FILE_NOT_UPLOADED'));
        }

        // BACKEND validation of the file field's validators.
        // The submit-time AJAX validation SKIPS file fields
        // (their value lives in $_FILES, not in the POST matrix).
        $validationError = $this->validateFileValidators($fileField, $fileInfo, $context, $block);
        if ($validationError !== null) {
            return new ActionResult(ResultStatus::ERROR, $actionConfig, $validationError);
        }

        $document = null;
        $revision = null;
        $finalPath = null;
        try {
            $document = BeanFactory::newBean('Documents');

            $modifications = stic_AWF_FormsUtils::populateBeanFromBlock($document, $block);

            // Guarantee mandatory fallbacks if not mapped in the form
            if (empty($document->active_date)) {
                $document->active_date = TimeDate::getInstance()->nowDbDate();
                $modifications['active_date'] = new FieldModification('active_date', FieldModificationStatus::APPLIED, $document->active_date);
            }
            if (empty($document->document_name)) {
                $document->document_name = 'AWF_Upload_' . time();
                $modifications['document_name'] = new FieldModification('document_name', FieldModificationStatus::APPLIED, $document->document_name);
            }
            if (empty($document->status_id)) {
                $document->status_id = 'Active';
                $modifications['status_id'] = new FieldModification('status_id', FieldModificationStatus::APPLIED, $document->status_id);
            }
            // Assign user if a default one is set
            if (!empty($context->defaultAssignedUserId)) {
                $document->assigned_user_id = $context->defaultAssignedUserId;
            }
            $document->save(false);

            // Create a DocumentRevision manually (the Documents module auto-creates
            // one only when $_FILES is populated, which isn't the case here)
            $revision = BeanFactory::newBean('DocumentRevisions');
            $revision->id = create_guid();
            $revision->new_with_id = true;
            $revision->document_id = $document->id;
            $revision->filename = $fileInfo['name'];
            $mimeSource = str_starts_with((string)$fileInfo['tmp_name'], 'upload://')
                ? UploadStream::path($fileInfo['tmp_name'])
                : $fileInfo['tmp_name'];
            $revision->file_mime_type = $mimeSource !== null ? mime_content_type($mimeSource) : null;
            $revision->file_ext = pathinfo($fileInfo['name'], PATHINFO_EXTENSION);
            $revision->revision = 1;
            $revision->save(false);

            // Link the revision back to the document
            $document->document_revision_id = $revision->id;
            $document->save(false);

            // Build relationship links with the AWF Response log before moving the
            // payload, so a relationship failure leaves the staged file retryable.
            if ($context->responseBean && $context->responseBean->load_relationship('stic_awf_responses_documents')) {
                $context->responseBean->stic_awf_responses_documents->add($document->id);
            }

            $finalPath = "upload://{$revision->id}";
            if (!$this->moveFileToRevision($fileInfo, $revision->id)) {
                throw new \RuntimeException('Failed moving binary payload to target path.');
            }
        } catch (\Throwable $e) {
            $this->compensateDocument($document, $revision, $finalPath, $context->responseBean);
            $GLOBALS['log']->error('Line ' . __LINE__ . ': ' . __METHOD__ . ": Advanced Web Forms: document save failed and was compensated: " . $e->getMessage());
            return new ActionResult(ResultStatus::ERROR, $actionConfig, $this->translateMsg('STORE_FAILED'));
        }

        // Register modifications and revision metadata in ActionResult
        $result = new ActionResult(ResultStatus::OK, $actionConfig, $this->translateMsg('DOCUMENT_CREATED', $document->document_name));
        $result->registerBeanModificationFromBlock($document, $block, BeanModificationType::CREATED, $modifications);
        $result->registerActionMetadata($document, [
            ['key' => 'revision_filename', 'label' => $this->translate('FILENAME_TEXT'), 'value' => $revision->filename],
        ], $block->getInstanceIndexKey());
        return $result;
    }

    /** Moves either an HTTP upload or a previously staged upload stream. */
    private function moveFileToRevision(array $fileInfo, string $revisionId): bool
    {
        $source = (string)($fileInfo['tmp_name'] ?? '');
        $target = "upload://{$revisionId}";
        if ($source === '') {
            return false;
        }
        if (str_starts_with($source, 'upload://')) {
            return (new UploadStream())->rename($source, $target);
        }
        return UploadStream::move_uploaded_file($source, $target);
    }

    /** 
     * Remove partial Document/Revision state on failure. 
     */
    private function compensateDocument(?SugarBean $document, ?SugarBean $revision, ?string $finalPath, ?SugarBean $responseBean): void
    {
        if ($finalPath !== null) {
            $realPath = UploadStream::path($finalPath);
            if ($realPath !== null && is_file($realPath)) {
                @unlink($realPath);
            }
        }
        if ($responseBean && $document && !empty($document->id)) {
            try {
                if ($responseBean->load_relationship('stic_awf_responses_documents')) {
                    $responseBean->stic_awf_responses_documents->delete($document->id);
                }
            } catch (\Throwable $cleanupError) {
                $GLOBALS['log']->warn('Could not remove compensated Document relationship: ' . $cleanupError->getMessage());
            }
        }
        if ($revision && !empty($revision->id)) {
            try {
                $revision->mark_deleted($revision->id);
            } catch (\Throwable $cleanupError) {
                $GLOBALS['log']->warn('Could not compensate DocumentRevision ' . $revision->id . ': ' . $cleanupError->getMessage());
            }
        }
        if ($document && !empty($document->id)) {
            try {
                $document->mark_deleted($document->id);
            } catch (\Throwable $cleanupError) {
                $GLOBALS['log']->warn('Could not compensate Document ' . $document->id . ': ' . $cleanupError->getMessage());
            }
        }
    }

    /**
     * Validates an uploaded file in the scope of its concrete group instance.
     * Returns an error message, or null when every applicable validator passes.
     */
    private function validateFileValidators(FormDataBlockField $fileField, array $fileInfo, ExecutionContext $context, DataBlockResolved $block): ?string {
        if (empty($fileField->validations)) {
            return null;
        }

        $validatorDefs = ActionDiscoveryService::discoverActions([ActionType::VALIDATOR]);
        foreach ($fileField->validations as $valConfig) {
            if (!empty($valConfig->conditions)
                && !stic_AWFUtils::evaluateConditionsForInstance(
                    $valConfig->conditions,
                    $context->formConfig,
                    $context->formData,
                    $block->getLoopIndexes()
                )) {
                continue;
            }

            foreach ($validatorDefs as $def) {
                if ($def->getName() === $valConfig->validator && $def instanceof ValidatorActionDefinition) {
                    if (!$def->validateBackend($fileInfo, (array)($valConfig->params ?? []))) {
                        $errorMsg = !empty($valConfig->message) ? $valConfig->message : $def->getDefaultErrorMessage();
                        $GLOBALS['log']->warn('Line ' . __LINE__ . ': ' . __METHOD__ . ": Advanced Web Forms: file field '{$fileField->name}' rejected by validator '{$valConfig->validator}': {$errorMsg}");
                        return $errorMsg;
                    }
                }
            }
        }

        return null;
    }
}
