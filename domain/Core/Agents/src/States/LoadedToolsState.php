<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Mcp\ToolListHistory;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Support\ChangedToolsPrompt;
use Generator;
use Override;

/**
 * Keeps which of the journal's tools the session loaded and in which version, and says once at the start of a turn what
 * changed in them, as a session never reads the description of a loaded tool again.
 */
#[State(AgentActorType::class, 'agents.loaded_tools', uniqueBy: new Some([]))]
final class LoadedToolsState extends ActorState
{
    /**
     * The version of each tool the agent has the description of, by the name of the tool.
     *
     * @var array<string, string>
     */
    public array $versions = [];

    public function __construct(private readonly ToolListHistory $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->versions = [...$this->versions, ...$incoming->versions];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->versions === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Lets go of every tool, as a new session loads them anew.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->versions = [];

        return [];
    }

    /**
     * Keeps the tools the call loaded in the version the session read. One that is kept already stays as it is: a session
     * that loads a tool again still gets the description it had.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        $loaded = array_diff_key(array_flip($call->loadedTools), $this->versions);

        if ($loaded !== []) {
            $read = $this->tools->toolVersionsReadBy($call->runId);

            $this->versions = [...$this->versions, ...array_intersect_key($read, $loaded)];
        }

        return [];
    }

    /**
     * Says what changed in the loaded tools, once the turn begins.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $current = array_intersect_key($this->tools->toolVersions(), $this->versions);
        $changed = array_diff_assoc($current, $this->versions);

        if ($changed === []) {
            return;
        }

        $changes = [];

        foreach (array_keys($changed) as $tool) {
            $changes[$tool] = $this->tools->changesSince($tool, $this->versions[$tool]);
        }

        yield new ContextLine(ChangedToolsPrompt::of($changes));

        yield new OnDelivery(fn (): array => $this->keep($changed));
    }

    // ----------[ Internals ]----------

    /**
     * Keeps the versions the notice was about.
     *
     * @param  array<string, string>  $versions
     * @return list<never>
     */
    private function keep(array $versions): array
    {
        $this->versions = [...$this->versions, ...$versions];

        return [];
    }
}
