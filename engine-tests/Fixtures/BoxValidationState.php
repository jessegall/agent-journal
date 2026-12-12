<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Attributes\State;
use App\Engine\Actors\Contracts\Actor;

/**
 * A test state: it counts tool uses, refuses one tool, refuses to stop through its behaviour, pushes a note on a prompt
 * and finishes when a tool finishes, stocking a box as it leaves.
 */
#[State(Actor::class, 'boxes.check')]
final class BoxValidationState extends ActorState
{
    public string $forbiddenTool = 'Rm';

    public int $toolUses = 0;

    public bool $isDone = false;

    public function behaviours(): array
    {
        return [new DeniesStop('Check the box first')];
    }

    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return iterable<StockBoxCommand>
     */
    public function onExit(): iterable
    {
        yield new StockBoxCommand('Checked box');
    }

    // ----------[ Hooks ]----------
    /**
     * @return iterable<ContextLine|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        $this->toolUses++;

        yield new ContextLine("Tool use {$this->toolUses}");

        if ($this->isForbiddenTool($call)) {
            yield StateResponse::deny("No {$call->toolName}");
        }
    }

    /**
     * @return iterable<BoxNoteState>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): iterable
    {
        yield new BoxNoteState();
    }

    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Whether the call is of the forbidden tool.
     */
    private function isForbiddenTool(HookCall $call): bool
    {
        return $call->toolName === $this->forbiddenTool;
    }
}
