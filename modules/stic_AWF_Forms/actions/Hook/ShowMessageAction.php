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
 * ShowMessageAction
 *
 * Terminal action that ends the flow showing a customizable message to the end user,
 * rendered with the same styles as the "data processed" message configured in step 4 (Design).
 * That message also acts as the default one when no terminal action runs at all.
 *
 * Implements ITerminalAction to stop the execution of the flow
 */
class ShowMessageAction extends HookActionDefinition implements ITerminalAction
{
    public function __construct()
    {
        $this->isActive = true;
        $this->isUserSelectable = true;
        $this->category = 'navigation';
        $this->baseLabel = 'LBL_SHOW_MESSAGE_ACTION';
    }

    /**
     * Defines the parameters that will be displayed in the wizard.
     */
    public function getParameters(): array
    {
        // The title of the message (optional; falls back to the "data processed" title of step 4)
        $paramTitle = new ActionParameterDefinition();
        $paramTitle->name = 'message_title';
        $paramTitle->text = $this->translate('TITLE_TEXT');
        $paramTitle->description = $this->translate('TITLE_DESC');
        $paramTitle->type = ActionParameterType::VALUE;
        $paramTitle->dataType = ActionDataType::TEXT;
        $paramTitle->required = false;
        $paramTitle->colSize = 'col-6';

        // The body of the message (required; rich text / controlled HTML, sanitized before rendering)
        $paramBody = new ActionParameterDefinition();
        $paramBody->name = 'message_body';
        $paramBody->text = $this->translate('BODY_TEXT');
        $paramBody->description = $this->translate('BODY_DESC');
        $paramBody->type = ActionParameterType::VALUE;
        $paramBody->dataType = ActionDataType::TEXTAREA;
        $paramBody->required = true;
        $paramBody->colSize = 'col-6';

        return [$paramTitle, $paramBody];
    }

    /**
     * Executes the message logic.
     */
    public function execute(ExecutionContext $context, FormAction $actionConfig): ActionResult
    {
        // Get the parameters
        $title = $actionConfig->getResolvedParameter('message_title');
        $body = $actionConfig->getResolvedParameter('message_body');

        $result = new ActionResult(ResultStatus::OK, $actionConfig, "Showing custom message to the end user");
        $result->setData(array (
            'title' => $title,
            'body' => $body
        ));
        return $result;
    }

    /**
     * Called only if execute() was successful.
     * This is where the 'exit', 'header' or HTML is rendered, losing control of execution.
     *
     * @param ExecutionContext $context Execution context of the action
     * @param ActionResult $executionResult Result of the execution of the action (last ActionResult)
     */
    public function performTerminal(ExecutionContext $context, ActionResult $executionResult): void {
        // Recover parameters from $executionResult
        $data = $executionResult->getData();
        $title = trim((string)($data['title'] ?? ''));
        $body = (string)($data['body'] ?? '');

        // Fall back to the "data processed" message of step 4 when a field is not set
        $layout = $context->formConfig?->layout;
        if ($title === '') {
            $title = $layout?->processed_form_title ?? translate('LBL_THEME_PROCESSED_FORM_TITLE_VALUE', 'stic_AWF_Forms');
        }
        if (trim($body) === '') {
            $body = $layout?->processed_form_text ?? translate('LBL_THEME_PROCESSED_FORM_TEXT_VALUE', 'stic_AWF_Forms');
        }

        // The title is plain text: escape it strictly
        $titleHtml = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

        // The body is content configured by the form administrator (never coming from the response):
        // if it contains no HTML tags, render it as plain text preserving line breaks;
        // otherwise sanitize the controlled HTML before rendering it
        if (!preg_match('/<\/?[a-zA-Z][^>]*>/', $body)) {
            $bodyHtml = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
        } else {
            $bodyHtml = SugarCleaner::cleanHtml($body, true);
        }

        // Render the final page reusing the "data processed" styles (it ends the request)
        stic_AWFUtils::renderGenericResponseHtml($context->formConfig, $titleHtml, $titleHtml, $bodyHtml);
    }
}
