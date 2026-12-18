<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Mcp\Tools\LearnShellClassificationTool;
use Domain\Core\Actors\Models\Actor;
use Generator;
use Override;

/**
 * Gives an agent the shell commands the journal has no rule for to classify, and refuses its tools once it used too
 * many without doing so; it leaves once every command is classified.
 */
#[State(Actor::class, 'agents.classify_commands', uniqueBy: new Some([]))]
final class ClassifyCommandsState extends ActorState implements ToolUseCounter
{
    /**
     * The commands still to classify, by their shape.
     *
     * @var array<string, string>
     */
    public array $unclassified = [];

    /**
     * The tools the agent used since it was first given commands to classify.
     */
    public int $toolUses = 0;

    /**
     * The commands the agent was not given yet.
     *
     * @var list<string>
     */
    public array $unannounced = [];

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        return [
            new ToolUseCountdown($this, $limit, $this->refusal()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $newShapes = array_diff_key($incoming->unclassified, $this->unclassified);

            $this->unclassified += $newShapes;

            $this->unannounced = [
                ...$this->unannounced,
                ...array_values($newShapes),
            ];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->unclassified === [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->unclassified !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countToolUse(): void
    {
        $this->toolUses++;
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent, once, the new commands to classify.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $limit = $this->settings->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);
        $tool = LearnShellClassificationTool::NAME;

        foreach ($this->unannounced as $text) {
            yield new ContextLine(__('agents.states.classify_commands.on_tool_finished.text', [
                'text' => $text,
                'tool' => $tool,
                'limit' => $limit,
            ]));
        }

        $this->unannounced = [];
    }

    // ----------[ Events ]----------

    /**
     * Lets go of a command once it was classified.
     *
     * @param  ShellClassificationCreated  $event
     * @return list<never>
     */
    public function onShellClassificationCreated(ShellClassificationCreated $event): array
    {
        unset($this->unclassified[$event->shape]);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Why the agent's tool is refused: the commands it still has to classify.
     */
    private function refusal(): string
    {
        $tool = LearnShellClassificationTool::NAME;
        $commands = implode(', ', array_map(self::quoted(...), array_values($this->unclassified)));

        return __('agents.states.classify_commands.refusal', ['tool' => $tool, 'commands' => $commands]);
    }

    /**
     * The command between backticks.
     */
    private static function quoted(string $command): string
    {
        return "`{$command}`";
    }
}
