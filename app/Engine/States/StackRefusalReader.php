<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\HeldToTalk;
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
        private ActorOriginReader $origins,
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
        return $this->refusalBy($this->frames->statesOf($this->current->actor()), $name, $arguments);
    }

    /**
     * Why the states that hold the agent to talking refuse the tool; none when they allow it or none holds it.
     *
     * @param  string  $name  of the tool
     * @param  array<string, mixed>  $arguments
     * @return Option<string>
     */
    public function heldRefusalOf(string $name, array $arguments): Option
    {
        // Without anyone from outside nobody is held, and the states are not read.
        if ($this->origins->actorIdsFromElsewhere() === []) {
            return new None();
        }

        $states = $this->frames->statesLike($this->current->actor(), HeldToTalk::class);
        $holding = array_values(array_filter($states, self::isHolding(...)));

        if ($holding === []) {
            return new None();
        }

        return $this->refusalBy($holding, $name, $arguments);
    }

    /**
     * Whether the state holds the agent to talking.
     */
    private static function isHolding(ActorState $state): bool
    {
        return $state instanceof HeldToTalk && $state->isHeldToTalk();
    }

    /**
     * Why these states refuse the tool; none when they allow it.
     *
     * @param  list<ActorState>  $states  the newest first
     * @param  string  $name
     * @param  array<string, mixed>  $arguments
     * @return Option<string>
     */
    private function refusalBy(array $states, string $name, array $arguments): Option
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

        $result = $this->walk->requestStates($states, HookType::ToolRequested, $this->toolUses->withToolUse($call));

        if (! $result->isRefused()) {
            return new None();
        }

        return $result->reason()->orElse(new Some(__('core.prompts.refused_call')));
    }
}
