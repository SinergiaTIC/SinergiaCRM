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

class ServerActionFlowExecutor {
    private ExecutionContext $context; 
    private ServerActionFactory $factory;
    private ParameterResolverService $resolver;

    public function __construct(ExecutionContext $context) {
        $this->context = $context;
        $this->factory = new ServerActionFactory();
        $this->resolver = new ParameterResolverService();
    }

    /**
     * Executes the main flow and manages errors by switching to the error flow if needed.
     * Terminal actions execute inline like any other action, but the first terminal
     * action whose execution conditions are met stops the flow: its ActionResult is
     * returned so the caller can invoke performTerminal() on it. Terminal actions
     * skipped by their conditions are ignored and execution continues with the next
     * one (e.g. the unconditional fallback), keeping single-terminal forms working
     * unchanged.
     * @param FormFlow $flowConfig The flow definition to execute.
     * @param ?FormFlow $errorFlowConfig The error flow definition (null if none).
     * @return ActionResult Returns last ActionResult
     */
    public function executeFlow(FormFlow $flowConfig, ?FormFlow $errorFlowConfig = null): ActionResult {
        $lastResult = new ActionResult(ResultStatus::OK, null);
        $lastActionConfig = null;
        try {
            $actions = $flowConfig->actions ?? [];

            // Preprocess formData to fill in missing boolean/checkbox fields (browsers don't send unchecked checkboxes)
            stic_AWFUtils::fillMissingBooleanFields($this->context->formConfig, $this->context->formData);

            foreach ($actions as $actionConfig) {
                $lastActionConfig = $actionConfig;

                // UI actions run entirely in the browser, so they never appear in the execution log
                if ($this->isUiAction($actionConfig->name)) {
                    continue;
                }

                // Requisite actions verification
                foreach ($actionConfig->requisite_actions as $reqActionId) {
                    if ($this->context->getResultForAction($reqActionId) === null) {
                        $GLOBALS['log']->warn('Line '.__LINE__.': '.__METHOD__.': '."Advanced Web Forms: Action '{$actionConfig->name}' (id: {$actionConfig->id}) requires action with id '{$reqActionId}' but it was not executed. Continuing anyway for backward compatibility.");
                    }
                }

                // Action executor creation
                $actionExecutor = $this->factory->createAction($actionConfig);

                // Check form type compatibility
                if (!empty($this->context->formType) && !empty($actionExecutor->supportedFormTypes)) {
                    if (!in_array($this->context->formType, $actionExecutor->supportedFormTypes)) {
                        $GLOBALS['log']->info('Line '.__LINE__.': '.__METHOD__.': '. "Advanced Web Forms: Skipping action '{$actionConfig->text}' because it does not support form type '{$this->context->formType}'.");
                        $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Form type '{$this->context->formType}' not supported.");
                        $this->context->addActionResult($skippedResult);
                        continue;
                    }
                }

                $paramDefinitions = $actionExecutor->getParameters();
                $paramConfigurations = $actionConfig->parameters;

                // Detect the deepest group referenced by any parameter or condition.
                // This mirrors the wizard's group binding: selectors and field-only
                // actions must also execute once per referenced group instance.
                $motorBlock = $this->resolveMotorBlock($paramDefinitions, $paramConfigurations, $actionConfig);

                $isTerminal = $actionExecutor instanceof ITerminalAction;
                $instanceDescriptors = $this->buildInstanceDescriptors($motorBlock);
                if (empty($instanceDescriptors)) {
                    // Group with zero active instances, or no instance in the
                    // current deferred ticket scope: skip the action.
                    $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Repeatable group '{$motorBlock?->name}' has no instances in the current scope.");
                    $this->context->addActionResult($skippedResult);
                    $lastResult = $skippedResult;
                    continue;
                }

                // Scalar conditions gate the whole action before entering the
                // instance loop. Instance-bound conditions are evaluated below.
                if (!stic_AWFUtils::evaluateScalarConditions($actionConfig->conditions, $this->context->formConfig, $this->context->formData)) {
                    $GLOBALS['log']->info('Line '.__LINE__.': '.__METHOD__.': '."Advanced Web Forms: Skipping action '{$actionConfig->text}' because scalar condition failed.");
                    $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Condition not met.");
                    $this->context->addActionResult($skippedResult);
                    continue;
                }

                
                // 7. Execution loop
                $pendingWaitResult = null;
                $terminalExecutedResult = null;
                foreach ($instanceDescriptors as $descriptor) {
                    $this->context->setInstanceIndexes($descriptor);

                    // Requisite check per instance
                    if (!$this->requisiteAllowsInstance($actionConfig, $descriptor)) {
                        $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Requisite action failed.");
                        $this->context->addActionResult($skippedResult);
                        $lastResult = $skippedResult;
                        continue;
                    }

                    // Per-instance conditions evaluation (inside loop)
                    if ($motorBlock !== null && !stic_AWFUtils::evaluateConditionsForInstance($actionConfig->conditions, $this->context->formConfig, $this->context->formData, $this->context->getInstanceIndexes())) {
                        $GLOBALS['log']->info('Line '.__LINE__.': '.__METHOD__.': '."Advanced Web Forms: Skipping instance of action '{$actionConfig->text}' (" . implode(':', $descriptor) . ") because condition failed.");
                        $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Condition not met for instance " . implode(':', $descriptor) . ".");
                        $this->context->addActionResult($skippedResult);
                        $lastResult = $skippedResult;
                        continue;
                    }

                    // Parameter resolution
                    try {
                        $resolvedParameters = $this->resolver->resolveAll($actionConfig, $paramDefinitions, $paramConfigurations, $this->context);
                        $actionConfig->setResolvedParameters($resolvedParameters);
                    } catch (UnactivatedOptionalBlockException $e) {
                        // Skip the action if a required parameter references an unactivated optional DataBlock
                        $GLOBALS['log']->info("Line " . __LINE__ . ": " . __METHOD__ . ": Action '{$actionConfig->name}' skipped: " . $e->getMessage());
                        $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Action skipped because required parameter '{$e->parameterName}' references unactivated optional DataBlock '{$e->blockName}'.");
                        $this->context->addActionResult($skippedResult);
                        continue;
                    }

                    // Execute the action
                    $lastResult = $actionExecutor->execute($this->context, $actionConfig);
                    $lastResult->setAction($actionExecutor);

                    // Context update
                    $this->context->addActionResult($lastResult);

                    // Error detection (evaluated BEFORE terminal/wait checks so error flows always trigger)
                    if ($lastResult->isError()) {
                        // If the action is marked to continue on error, log the error and continue with the next instance.
                        if ($actionConfig->continue_on_error) {
                            $lastResult->status = ResultStatus::SKIPPED;
                            $lastResult->message = "Ignored Error: " . $lastResult->message;
                            $GLOBALS['log']->warn('Line '.__LINE__.': '.__METHOD__.': '. "Advanced Web Forms: Action '{$actionConfig->name}' failed but is marked to continue. Error: " . $lastResult->message);
                            continue;
                        }

                        $this->context->setInstanceIndexes([]);

                        // If there's an error flow: immediately switch to the error flow
                        if ($errorFlowConfig !== null) {
                            return $this->executeFlow($errorFlowConfig);
                        }
                        // If there is no error flow, finish
                        return $lastResult;
                    }
                    // Non-blocking deferred action (OK_DEFERRED): mark response as waiting,
                    // process remaining group instances, and continue with downstream actions.
                    if ($lastResult->isDeferred()) {
                        if ($this->context->responseBean && $this->context->responseBean->status !== 'awaiting_action') {
                            $this->context->responseBean->is_automated_save = true;
                            $this->context->responseBean->status = 'awaiting_action';
                            $this->context->responseBean->save();
                        }

                        $GLOBALS['log']->info('Line '.__LINE__.': '.__METHOD__.': '. "Advanced Web Forms: Non-blocking deferred ticket created by action '{$actionConfig->name}'. Reason: " . $lastResult->message);
                        if ($isTerminal) {
                            $terminalExecutedResult = $lastResult;
                            break;
                        }
                        continue;
                    }

                    // Blocking deferred action (WAIT): mark response as waiting and pause flow after instances.
                    if ($lastResult->isWait()) {
                        if ($this->context->responseBean && $this->context->responseBean->status !== 'awaiting_action') {
                            $this->context->responseBean->is_automated_save = true;
                            $this->context->responseBean->status = 'awaiting_action';
                            $this->context->responseBean->save();
                        }

                        $GLOBALS['log']->info('Line '.__LINE__.': '.__METHOD__.': '. "Advanced Web Forms: Flow paused by action '{$actionConfig->name}'. Reason: " . $lastResult->message);
                        $pendingWaitResult = $lastResult;
                        if ($isTerminal) {
                            $terminalExecutedResult = $lastResult;
                            break;
                        }
                        continue;
                    }

                    // Synchronous terminal actions run once, after finding the first valid instance.
                    if ($isTerminal) {
                        $terminalExecutedResult = $lastResult;
                        break;
                    }
                }

                if ($pendingWaitResult !== null) {
                    $this->context->setInstanceIndexes([]);
                    return $pendingWaitResult;
                }

                // The first terminal action whose conditions are met ends the flow: 
                // return its ActionResult so the caller can invoke performTerminal() on it.
                if ($terminalExecutedResult !== null) {
                    $this->context->setInstanceIndexes([]);
                    return $terminalExecutedResult;
                }

                // Reset the instance indexes after the action execution
                $this->context->setInstanceIndexes([]);
            }
        } catch (\Throwable $t) {
            // Catch any Exception or PHP Fatal Error and convert it into a context error
            $GLOBALS['log']->fatal('Line '.__LINE__.': '.__METHOD__.': '."CRITICAL ERROR in ServerActionFlowExecutor: " . $t->getMessage());
            $lastResult = $this->context->addError($t, $lastActionConfig);
            
            // If there's an error flow: immediately switch to it
            if ($errorFlowConfig !== null) {
                try {
                    return $this->executeFlow($errorFlowConfig);
                } catch (\Throwable $t2) {
                    $lastResult = $this->context->addError($t2, $lastActionConfig);
                    $GLOBALS['log']->fatal('Line '.__LINE__.': '.__METHOD__.': '."Double Fault: Error flow failed too: " . $t2->getMessage());
                }
            }

            // If there is no error flow, we finish
            return $lastResult; 
        }
        
        return $lastResult;
    }

    /**
     * Returns the instance scope restored from a deferred ticket, or null for
     * normal executions and global/scalar tickets.
     */
    private function getDeferredInstanceScope(): ?array {
        if ($this->context->deferredContext === null) {
            return null;
        }
        $indexes = array_map('intval', $this->context->deferredContext->instanceIndexes);
        return $indexes === [] ? null : $indexes;
    }

    /**
     * Matches an enumerated descriptor with the deferred ticket scope. A
     * shallower descriptor inherits the full ticket stack so scalar/parent
     * actions still see the complete instance context.
     */
    private function matchDeferredScope(array $descriptor, array $scope): ?array {
        $commonDepth = min(count($descriptor), count($scope));
        if (array_slice($descriptor, 0, $commonDepth) !== array_slice($scope, 0, $commonDepth)) {
            return null;
        }
        return count($descriptor) < count($scope) ? $scope : $descriptor;
    }

    /**
     * Builds every in-scope instance descriptor. Terminal compatibility is
     * evaluated later, after conditions, requisites and parameter resolution.
     */
    private function buildInstanceDescriptors(?FormDataBlock $motorBlock): array {
        $deferredScope = $this->getDeferredInstanceScope();
        if ($motorBlock === null) {
            return $deferredScope === null ? [[]] : [$deferredScope];
        }

        $resolvedInstances = DataBlockResolved::resolveInstances($motorBlock, $this->context->formData, $this->context);
        if (empty($resolvedInstances)) {
            return [];
        }

        $descriptors = array_map(fn($instance) => $instance->loopIndexes, $resolvedInstances);
        if ($deferredScope !== null) {
            $scopedDescriptors = [];
            foreach ($descriptors as $descriptor) {
                $matched = $this->matchDeferredScope($descriptor, $deferredScope);
                if ($matched !== null) {
                    $scopedDescriptors[] = $matched;
                }
            }
            $descriptors = $scopedDescriptors;
        }

        return $descriptors;
    }

    /**
     * Finds the deepest data block referenced by an action parameter or
     * execution condition. A DataBlock can be selected directly, through an
     * option selector, or indirectly by a field/field-list parameter.
     *
     * @param ActionParameterDefinition[] $paramDefinitions
     * @param FormActionParameter[] $paramConfigurations
     * @param FormAction $actionConfig
     * @return ?FormDataBlock
     */
    private function resolveMotorBlock(array $paramDefinitions, array $paramConfigurations, FormAction $actionConfig): ?FormDataBlock {
        $parameterConfigs = [];
        foreach ($paramConfigurations as $paramConfig) {
            $parameterConfigs[$paramConfig->name] = $paramConfig;
        }

        $motorBlock = null;
        $considerBlock = function ($blockId) use (&$motorBlock): void {
            if (!is_string($blockId) || $blockId === '') {
                return;
            }
            $block = $this->context->formConfig->data_blocks[$blockId] ?? null;
            if ($block === null || $block->getLoopDepth() === 0) {
                return;
            }
            if ($motorBlock === null || $block->getLoopDepth() > $motorBlock->getLoopDepth()) {
                $motorBlock = $block;
            }
        };

        $considerField = function ($fieldKey) use ($considerBlock): void {
            if (!is_string($fieldKey) || $fieldKey === '') {
                return;
            }
            $fieldKey = trim($fieldKey);
            if (str_starts_with($fieldKey, '_detached.')) {
                $fieldKey = substr($fieldKey, strlen('_detached.'));
            }
            $dotPosition = strpos($fieldKey, '.');
            if ($dotPosition === false || $dotPosition === 0) {
                return;
            }
            $blockName = substr($fieldKey, 0, $dotPosition);
            foreach ($this->context->formConfig->data_blocks as $block) {
                if ($block->name === $blockName) {
                    $considerBlock($block->id);
                    return;
                }
            }
        };

        $considerFieldList = function ($fieldList) use ($considerField): void {
            if (!is_string($fieldList) || $fieldList === '') {
                return;
            }
            foreach (explode(',', $fieldList) as $fieldKey) {
                $considerField($fieldKey);
            }
        };

        foreach ($paramDefinitions as $paramDef) {
            $paramConfig = $parameterConfigs[$paramDef->name] ?? null;
            $value = $paramConfig?->value ?? $paramDef->defaultValue;

            switch ($paramDef->type) {
                case ActionParameterType::DATA_BLOCK:
                    $considerBlock($value);
                    break;

                case ActionParameterType::FIELD:
                    $considerField($value);
                    break;

                case ActionParameterType::FIELD_LIST:
                    $considerFieldList($value);
                    break;

                case ActionParameterType::OPTION_SELECTOR:
                    $selectedOption = $paramConfig?->selectedOption ?? '';
                    foreach ($paramDef->selectorOptions as $optionDef) {
                        if ($optionDef->name !== $selectedOption) {
                            continue;
                        }
                        switch ($optionDef->resolvedType) {
                            case ActionParameterType::DATA_BLOCK:
                                $considerBlock($value);
                                break;
                            case ActionParameterType::FIELD:
                                $considerField($value);
                                break;
                            case ActionParameterType::FIELD_LIST:
                                $considerFieldList($value);
                                break;
                        }
                        break;
                    }
                    break;
            }
        }

        foreach ($actionConfig->conditions as $condition) {
            $considerField($condition->field_name ?? '');
        }

        return $motorBlock;
    }

    /**
     * Iterates through all actions in a flow, skips non-terminal ones,
     * and executes the first terminal action that satisfies its execution conditions.
     *
     * @param FormFlow $flowConfig The flow definition to evaluate.
     */
    public function executeTerminalActionOnly(FormFlow $flowConfig): void {
        if (empty($flowConfig->actions)) {
            return;
        }

        foreach ($flowConfig->actions as $actionConfig) {
            try {
                // UI actions run entirely in the browser: nothing to execute on the server
                if ($this->isUiAction($actionConfig->name)) {
                    continue;
                }

                // Instantiate the action executor to check its type and interface
                $actionExecutor = $this->factory->createAction($actionConfig);

                // Skip non-terminal actions
                if (!($actionExecutor instanceof ITerminalAction)) {
                    continue;
                }

                // Parameter resolution and instance scope use the same rules
                // as the main flow. Terminal actions still execute once.
                $paramDefinitions = $actionExecutor->getParameters();
                $paramConfigurations = $actionConfig->parameters;
                $motorBlock = $this->resolveMotorBlock($paramDefinitions, $paramConfigurations, $actionConfig);
                $instanceDescriptors = $this->buildInstanceDescriptors($motorBlock);
                if (empty($instanceDescriptors)) {
                    continue;
                }
                if (!stic_AWFUtils::evaluateScalarConditions($actionConfig->conditions, $this->context->formConfig, $this->context->formData)) {
                    continue;
                }

                foreach ($instanceDescriptors as $descriptor) {
                    $this->context->setInstanceIndexes($descriptor);
                    if (!$this->requisiteAllowsInstance($actionConfig, $descriptor)) {
                        continue;
                    }
                    if ($motorBlock !== null
                        && !stic_AWFUtils::evaluateConditionsForInstance($actionConfig->conditions, $this->context->formConfig, $this->context->formData, $descriptor)) {
                        continue;
                    }

                    try {
                        $resolvedParameters = $this->resolver->resolveAll($actionConfig, $paramDefinitions, $paramConfigurations, $this->context);
                        $actionConfig->setResolvedParameters($resolvedParameters);
                    } catch (UnactivatedOptionalBlockException $e) {
                        $GLOBALS['log']->info("Line " . __LINE__ . ": " . __METHOD__ . ": Action '{$actionConfig->name}' skipped: " . $e->getMessage());
                        $skippedResult = new ActionResult(ResultStatus::SKIPPED, $actionConfig, "Action skipped because required parameter '{$e->parameterName}' references unactivated optional DataBlock '{$e->blockName}'.");
                        $this->context->addActionResult($skippedResult);
                        continue;
                    }

                    $executionResult = $actionExecutor->execute($this->context, $actionConfig);
                    $actionExecutor->performTerminal($this->context, $executionResult);
                    return;
                }

            } catch (\Throwable $t) {
                $GLOBALS['log']->error('Line '.__LINE__.': '.__METHOD__.': '. "Advanced Web Forms: Failed to evaluate or execute terminal action '{$actionConfig->name}': " . $t->getMessage());
            }
        }
    }

    /**
     * Whether the action is a UI action: it runs entirely in the browser
     * (its assets are injected into the form at render time) and must be
     * skipped by the server-side flow execution.
     */
    private function isUiAction(string $actionName): bool
    {
        static $uiActions = null;
        if ($uiActions === null) {
            $uiActions = [];
            foreach (ActionDiscoveryService::discoverActions([ActionType::UI]) as $uiAction) {
                $uiActions[] = $uiAction->getName();
            }
        }
        return in_array($actionName, $uiActions, true);
    }

    /**
     * Per-instance requisite gate. The result of an unrolled action is stored
     * under a per-instance key ({id}_{i} / {id}_{i}_{j}), so the lookup must
     * use the current descriptor; the plain-id lookup (kept as a fallback for
     * non-unrolled requisites) always returns instance 0's outcome.
     */
    private function requisiteAllowsInstance($actionConfig, array $descriptor): bool {
        $instanceKey = $this->context->getInstanceIndexKey();
        foreach ($actionConfig->requisite_actions as $reqActionId) {
            $reqResult = $this->context->getResultForAction($reqActionId, $instanceKey);
            if ($reqResult === null) {
                // Not executed at all: keep the legacy backward-compatible behaviour.
                $reqResult = $this->context->getResultForAction($reqActionId);
            }
            if ($reqResult !== null && $reqResult->isError()) {
                $GLOBALS['log']->warning('Line '.__LINE__.': '.__METHOD__.': '."Advanced Web Forms: Action '{$actionConfig->name}' skipped for instance " . (empty($descriptor) ? 'global' : implode(':', $descriptor)) . " because requisite action '{$reqActionId}' failed.");
                return false;
            }
        }
        return true;
    }
}
