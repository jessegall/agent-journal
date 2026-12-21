<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Contracts\KnownCommandReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Mcp\Tools\LearnShellClassificationTool;
use Generator;
use Override;

/**
 * Gives an agent the shell commands the journal has no rule for to classify, and refuses its tools once it used too
 * many without doing so. What is still open is asked of the journal each time, so it leaves once every command is known,
 * whoever classified it.
 */
#[State(Actor::class, 'agents.classify_commands', uniqueBy: new Some([]))]
final class ClassifyCommandsState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * The commands given to classify, by their shape; those classified since are among them.
     *
     * @var array<string, string>
     */
    public array $unclassified = [];

    /**
     * The commands the agent was not given yet.
     *
     * @var list<string>
     */
    public array $unannounced = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly KnownCommandReader $known,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        return [new ToolUseCountdown($this, $limit, $this->refusal())];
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

            $this->unannounced = [...$this->unannounced, ...array_values($newShapes)];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return ! $this->isCounting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->stillUnknown() !== [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent, once, the new commands to classify.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        $limit = $this->settings->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);
        $tool = LearnShellClassificationTool::NAME;

        if ($this->unannounced !== []) {
            yield new ContextLine(__('agents.prompts.classify_commands', [
                'commands' => implode(', ', array_map(self::quoted(...), $this->unannounced)),
                'tool' => $tool,
                'limit' => $limit,
            ]));
        }

        $this->unannounced = [];
    }

    // ----------[ Internals ]----------

    /**
     * Why the agent's tool is refused: the commands it still has to classify.
     */
    private function refusal(): string
    {
        $tool = LearnShellClassificationTool::NAME;
        $commands = implode(', ', array_map(self::quoted(...), $this->stillUnknown()));

        return __('agents.prompts.classify_commands_first', [
            'tool' => $tool,
            'commands' => $commands,
        ]);
    }

    /**
     * The commands the journal does not know yet.
     *
     * @return list<string>
     */
    private function stillUnknown(): array
    {
        $isUnknown = fn (string $command): bool => ! $this->known->isKnown($command);

        return array_values(array_filter($this->unclassified, $isUnknown));
    }

    /**
     * The command between backticks.
     */
    private static function quoted(string $command): string
    {
        return "`{$command}`";
    }
}
