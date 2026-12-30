<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Enums\HookType;

/**
 * Reads whether the states of the acting actor refuse a tool of the journal, for a call no hook named. It saves nothing.
 */
final readonly class StackRefusalReader
{
    public function __construct(
        private CurrentActor $current,
        private KnownFrameReader $frames,
        private StackWalk $walk,
        private ToolUseReader $toolUses,
    ) {}

    /**
     * Why the states refuse the tool with these arguments; none when they allow it.
     *
     * @param  string  $name  of the tool, such as agents_delete_work
     * @param  array<string, mixed>  $arguments
     * @return Option<string>
     */
    public function refusalOf(string $name, array $arguments): Option
    {
        $hookName = JournalTool::hookNameOf($name);

        $payload = [
            'tool_name' => $hookName,
            'tool_input' => $arguments,
        ];

        $call = new HookCall(
            HookType::ToolRequested->value,
            $payload,
            ToolType::Journal,
            toolName: new Some($hookName),
        );

        $states = $this->frames->statesOf($this->current->actor());

        $result = $this->walk->requestStates($states, HookType::ToolRequested, $this->toolUses->withToolUse($call));

        if (! $result->isRefused()) {
            return new None();
        }

        return $result->reason()->orElse(new Some(__('core.prompts.refused_call')));
    }
}
