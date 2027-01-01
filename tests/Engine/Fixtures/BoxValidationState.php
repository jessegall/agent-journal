<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Generator;
use Override;

/**
 * A test state: it counts tool uses, refuses one tool, refuses to stop through its behaviour, pushes a note on a prompt
 * and finishes when a tool finishes, stocking a box as it leaves.
 */
#[State(Actor::class, 'boxes.check')]
final class BoxValidationState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    /**
     * Why a stop is refused.
     */
    public const string STOP_REFUSAL = 'Check the box first';

    /**
     * The label of the box stocked as the state leaves.
     */
    public const string CHECKED_LABEL = 'Checked box';

    public string $forbiddenTool = 'Rm';

    public int $toolUses = 0;

    public bool $isDone = false;

    /**
     * What the agent reads at its tool use of that number.
     */
    public static function toolUseText(int $toolUses): string
    {
        return "Tool use {$toolUses}";
    }

    /**
     * Why the tool is refused.
     */
    public static function refusalOf(string $toolName): string
    {
        return "No {$toolName}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        return [new DeniesStop(self::STOP_REFUSAL)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return Generator<mixed, StockBoxCommand>
     */
    #[Override]
    public function onExit(): Generator
    {
        yield new StockBoxCommand(self::CHECKED_LABEL);
    }

    // ----------[ Hooks ]----------

    /**
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $this->toolUses++;

        yield new ContextLine(self::toolUseText($this->toolUses));

        if ($this->isForbiddenTool($call)) {
            yield StateResponse::deny(self::refusalOf($this->forbiddenTool));
        }
    }

    /**
     * @param  HookCall  $call
     * @return Generator<mixed, BoxNoteState>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield new BoxNoteState();
    }

    /**
     * @param  HookCall  $call
     * @return iterable
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        $this->isDone = true;

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the call is of the forbidden tool.
     */
    private function isForbiddenTool(HookCall $call): bool
    {
        return $call->toolName->select($this->forbiddenTool)->isDefined();
    }
}
