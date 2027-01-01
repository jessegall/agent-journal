<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Shell\Lines\RefusedLineMatcher;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\ToolRuleType;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Data\TriggerConditionData;

/**
 * Says whether a tool call is one a condition before a tool is about, without holding it.
 */
final readonly class BeforeToolMatcher
{
    /**
     * The tool of the journal that runs a line.
     */
    private const string PROCESS_TOOL = 'processes_start';

    public function __construct(private RefusedLineMatcher $lines) {}

    /**
     * Whether the trigger's rules for the condition cover the call.
     */
    public function meets(BeforeTool $trigger, TriggerConditionData $condition, HookCall $call): bool
    {
        return array_any(
            $trigger->rules($condition, 'met'),
            fn (ToolRuleData $rule): bool => $this->covers($rule, $call),
        );
    }

    /**
     * Whether the rule covers the call.
     */
    private function covers(ToolRuleData $rule, HookCall $call): bool
    {
        if ($rule->type->isNot(ToolRuleType::RefusedCommands)) {
            return $rule->appliesTo($call);
        }

        if (! self::runsLine($call)) {
            return false;
        }

        foreach ($call->requestedLine() as $line) {
            return $this->lines->refusalsOf($line, $rule->refusedCommands) !== [];
        }

        return false;
    }

    /**
     * Whether the call runs a shell line, in the shell of the driver or as a process.
     */
    private static function runsLine(HookCall $call): bool
    {
        foreach ($call->toolName->filter(JournalTool::isNamed(...)) as $name) {
            return JournalTool::nameOf($name) === self::PROCESS_TOOL;
        }

        return $call->toolType->is(ToolType::Shell);
    }
}
