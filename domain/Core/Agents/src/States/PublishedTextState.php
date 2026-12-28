<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Engine\Publishing\Events\AgentPublicationVersionSelected;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Dto\InstructionPieces;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\JournalTeacherReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Generator;
use Override;

/**
 * Keeps which text of the journal an agent that runs in a place of its own read, and gives it what changed in a newer
 * pinned one at its next tool.
 */
#[StaleAfter(AgentPublicationVersionSelected::class)]
#[State(AgentActorType::class, 'agents.published_text', uniqueBy: new Some([]))]
final class PublishedTextState extends ActorState implements ToolTextSource
{
    /**
     * How many characters of changed pieces go with a hook; with more the agent reads its overview again.
     */
    private const int CHANGED_CHARACTERS_LIMIT = 8_000;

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

    /**
     * The digest of each piece of that text by its name; empty when the agent was given none since they are kept.
     *
     * @var array<string, string>
     */
    public array $sentPieceDigests = [];

    /**
     * The version of the agent's files that is in use, read once for each time the state is built; never stored.
     *
     * @var Option<string>
     */
    private Option $versionInUse;

    public function __construct(
        private readonly PublishedTextReader $publishedText,
        private readonly StateBuilder $states,
        private readonly WalkedAgentReader $agents,
        private readonly JournalTeacherReader $teachers,
    ) {}

    /**
     * Gives the agent the pieces that changed when its pinned text is newer than the one it was given.
     *
     * @param  ToolCaller  $caller
     * @return Generator<mixed, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        if (! $this->runsOutsideContainer()) {
            return;
        }

        foreach ($this->newerText() as $text) {
            // One text, as all of it is given or nothing is.
            foreach (Option::fromValue($this->newerLines()) as $lines) {
                yield ToolRuleData::text(self::digestOf($text), implode("\n", $lines));
            }
        }
    }

    /**
     * Keeps that the agent was given the newer text, with the states in which it reads the whole again. A text that
     * changed once more since then is given with the next tool.
     *
     * @param  list<string>  $keys
     * @return list<ActorState>
     */
    #[Override]
    public function releaseTexts(array $keys): array
    {
        $given = $this->newerText()
            ->filter(static fn (string $text): bool => in_array(self::digestOf($text), $keys, true));

        foreach ($given as $text) {
            $changes = $this->changesIn(InstructionPieces::ofText($text));

            $this->comparedVersion = $this->currentVersion();

            $this->keepSent($text);

            return array_values(array_filter($changes, static fn (object $change): bool => $change instanceof ActorState));
        }

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps which text the agent reads when its session starts.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($this->runsOutsideContainer()) {
            foreach ($this->publishedText->textOf($this->actorId) as $text) {
                $this->keepSent($text);
            }
        }

        return [];
    }

    /**
     * Keeps which version of the agent's files was compared when it brought nothing for the agent to read.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        if (! $this->runsOutsideContainer()) {
            return [];
        }

        $version = $this->currentVersion();

        if ($version->isSameAs($this->comparedVersion) || $this->newerLines() !== []) {
            return [];
        }

        $this->comparedVersion = $version;

        return [];
    }

    // ----------[ Events ]----------

    /**
     * Has the newer text lie ready for the agent's next tool, as its rules are read again after this event.
     *
     * @param  AgentPublicationVersionSelected  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentPublicationVersionSelected(AgentPublicationVersionSelected $event): array
    {
        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The version of the agent's files that is in use; none before the first.
     *
     * @return Option<string>
     */
    private function currentVersion(): Option
    {
        return $this->versionInUse ??= $this->publishedText->versionOf($this->actorId);
    }

    /**
     * The agent's pinned text when it differs from the one the agent was given; none while its files are those that were
     * compared last.
     *
     * @return Option<string>
     */
    private function newerText(): Option
    {
        if ($this->currentVersion()->isSameAs($this->comparedVersion)) {
            return new None();
        }

        return $this->publishedText->pinnedTextOf($this->actorId)->filter($this->isNewer(...));
    }

    /**
     * What the agent reads of its newer text; empty when it has none, or only its order changed.
     *
     * @return list<string>
     */
    private function newerLines(): array
    {
        $changes = $this->newerText()->map(InstructionPieces::ofText(...))->map($this->changesIn(...))->getOrElse([]);
        $lines = array_filter($changes, static fn (object $change): bool => $change instanceof ContextLine);

        return array_values(array_map(static fn (ContextLine $line): string => $line->text, $lines));
    }

    /**
     * What the agent reads of the newer pieces: those that changed, or what has it read the whole text again when
     * they are too long or the journal has no digests of those it read.
     *
     * @param  InstructionPieces  $pieces
     * @return list<ActorState|ContextLine>
     */
    private function changesIn(InstructionPieces $pieces): array
    {
        $changed = $pieces->changedSince($this->sentPieceDigests);
        $isTooLong = mb_strlen($changed) > self::CHANGED_CHARACTERS_LIMIT;

        if (blank($this->sentPieceDigests) || $isTooLong) {
            return $this->readAgain();
        }

        $lines = [];

        if (filled($changed)) {
            $lines[] = new ContextLine(__('agents.prompts.instructions_replaced', ['pieces' => $changed]));
        }

        $gone = $pieces->goneSince($this->sentPieceDigests);

        if (filled($gone)) {
            $lines[] = new ContextLine(__('agents.prompts.instructions_gone', ['names' => implode(', ', $gone)]));
        }

        return $lines;
    }

    /**
     * What has the agent read the whole text again: from the domain that teaches it, or else in its overview.
     *
     * @return list<ActorState|ContextLine>
     */
    private function readAgain(): array
    {
        foreach ($this->teachers->first() as $teacher) {
            $reading = $teacher->readAgain();

            return [
                new ContextLine($reading->line),
                $this->states->build($reading->state, $reading->values, $this->actorId),
            ];
        }

        return [
            new ContextLine(__('agents.prompts.instructions_changed', ['tool' => ReadOverviewTool::NAME])),
            $this->states->build(ReadOverviewState::class, [], $this->actorId),
        ];
    }

    /**
     * Keeps that the agent was given the text.
     */
    private function keepSent(string $text): void
    {
        $this->sentTextDigest = new Some(self::digestOf($text));
        $this->sentPieceDigests = InstructionPieces::ofText($text)->digests();
    }

    /**
     * Whether the agent's driver works outside the agent's container, such as a terminal on the user's machine, where
     * the journal's files are not mounted and its text comes with the hooks.
     */
    private function runsOutsideContainer(): bool
    {
        return $this->agents->agentOf($this->actorId)->filter(self::worksOutsideAgentContainer(...))->isDefined();
    }

    /**
     * Whether the agent works on the user's own machine.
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
