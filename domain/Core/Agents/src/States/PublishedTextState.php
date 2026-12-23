<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WalkedAgentReader;

/**
 * Gives an agent that runs in a place of its own the journal's text at the start of each turn, and a newer pinned text
 * at its next tool.
 */
#[State(AgentActorType::class, 'agents.published_text', uniqueBy: new Some([]))]
final class PublishedTextState extends ActorState
{
    /**
     * The digest of the text the agent was last given; none before the first.
     *
     * @var Option<string>
     */
    public Option $sentTextDigest;

    /**
     * The version of the agent's files whose text was last compared; none before the first.
     *
     * @var Option<string>
     */
    public Option $comparedVersion;

    public function __construct(
        private readonly PublishedTextReader $publishedText,
        private readonly StateBuilder $states,
        private readonly WalkedAgentReader $agents,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Keeps which text the agent reads in its overview when its session starts.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($this->runsOutsideContainer()) {
            $this->sentTextDigest = $this->publishedText->textOf($this->actorId)->map(self::digestOf(...));
        }

        return [];
    }

    /**
     * Has the agent read its overview again when its pinned text is newer than the one it was given.
     *
     * @param  HookCall  $call
     * @return list<ActorState|ContextLine>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        if (! $this->runsOutsideContainer()) {
            return [];
        }

        $version = $this->publishedText->versionOf($this->actorId);

        if ($version->isSameAs($this->comparedVersion)) {
            return [];
        }

        $this->comparedVersion = $version;

        foreach ($this->publishedText->pinnedTextOf($this->actorId)->filter($this->isNewer(...)) as $text) {
            $this->sentTextDigest = new Some(self::digestOf($text));

            return [
                new ContextLine(__('agents.prompts.instructions_changed', ['tool' => ReadOverviewTool::NAME])),
                $this->states->build(ReadOverviewState::class, [], $this->actorId),
            ];
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent's driver works outside the agent's container, such as a terminal on the user's machine, where
     * the journal's files are not mounted and its text comes with the hooks.
     */
    private function runsOutsideContainer(): bool
    {
        $agent = $this->agents->agentOf($this->actorId);

        return $agent->filter(self::worksOutsideAgentContainer(...))->isDefined();
    }

    /**
     * Whether the agent works outside its container.
     */
    private static function worksOutsideAgentContainer(Agent $agent): bool
    {
        return ! $agent->worksInAgentContainer();
    }

    /**
     * Whether the text differs from the one the agent was last given.
     */
    private function isNewer(string $text): bool
    {
        $digest = self::digestOf($text);

        return $this->sentTextDigest->select($digest)->isEmpty();
    }

    /**
     * The digest of a text.
     */
    private static function digestOf(string $text): string
    {
        return hash('sha256', $text);
    }
}
