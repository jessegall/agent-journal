<?php

declare(strict_types=1);

namespace Domain\Artifacts\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Artifacts\Commands\ReportBrokenScreens\ReportBrokenScreensCommand;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Dto\ScreensNotice;
use Domain\Artifacts\Dto\ScreensStanding;
use Domain\Artifacts\Events\ArtifactDeleted;
use Domain\Artifacts\Events\ArtifactPublished;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\ScreensReport;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Override;

/**
 * Holds an agent that published screens that are not shown to repairing them: it refuses a stop and reminds it, until a
 * newer version shows all of them, the artifact is gone or a few stops were refused.
 */
#[State(AgentActorType::class, 'artifacts.repair_screens', uniqueBy: new Some(['artifactId']))]
final class RepairScreensState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * The setting of how many tool uses pass between two reminders.
     */
    public const string TOOL_USES_PER_REMINDER = 'artifacts.tool_uses_per_screen_reminder';

    /**
     * How many stops in a row are refused; the next one goes through.
     */
    private const int REFUSED_STOPS_LIMIT = 3;

    public string $artifactId;

    /**
     * The version whose screens are not shown.
     */
    public int $version = 0;

    /**
     * The names of those screens.
     *
     * @var list<string>
     */
    public array $screens = [];

    public int $refusedStops = 0;

    /**
     * Whether nothing is left to repair, or the agent was let go.
     */
    public bool $isDone = false;

    public function __construct(
        private readonly ScreensReport $report,
        private readonly Settings $settings,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->keep($incoming->version, $incoming->screens);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return ! $this->isDone;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Hooks ]----------

    /**
     * Refuses the stop while screens are not shown, but not while a repair is still being made; after a few times it
     * lets the agent stop and has the user notified.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery|ReportBrokenScreensCommand>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $standing = $this->standing();

        if ($standing->filter(static fn (ScreensStanding $found): bool => $found->isPending)->isDefined()) {
            return;
        }

        foreach ($standing->filter(static fn (ScreensStanding $found): bool => $found->isBroken()) as $broken) {
            yield from $this->refuse($broken);

            return;
        }

        yield new OnDelivery($this->finish(...));
    }

    /**
     * Reminds the agent of the screens every so many tool uses.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $this->countToolUse();

        if ($this->toolUses < max(1, $this->settings->numberOf(self::TOOL_USES_PER_REMINDER))) {
            return;
        }

        $this->restartToolUses();

        foreach ($this->standing()->filter(static fn (ScreensStanding $found): bool => $found->isBroken()) as $broken) {
            yield new ContextLine(__('artifacts.prompts.repair.reminder', $this->wordsOf($broken)));
        }
    }

    // ----------[ Events ]----------

    /**
     * Looks again when a newer version is there.
     *
     * @param  ArtifactPublished  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onArtifactPublished(ArtifactPublished $event): array
    {
        return $this->lookAgain($event->artifactId);
    }

    /**
     * Looks again when the screens of a version are made.
     *
     * @param  ArtifactScreensMade  $event
     * @return list<never>
     */
    #[ForActor('publisherId')]
    public function onArtifactScreensMade(ArtifactScreensMade $event): array
    {
        return $this->lookAgain($event->artifactId);
    }

    /**
     * Lets go of a deleted artifact.
     *
     * @param  ArtifactDeleted  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onArtifactDeleted(ArtifactDeleted $event): array
    {
        if ($event->artifactId === $this->artifactId) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Lets go of an artifact that was handed over.
     *
     * @param  RecordTransferred  $event
     * @return list<never>
     */
    #[ForActor('giverId')]
    public function onRecordTransferred(RecordTransferred $event): array
    {
        if ($event->record === RecordReference::to(Artifact::class, $this->artifactId)->toText()) {
            $this->isDone = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * @param  ScreensStanding  $broken
     * @return Generator<mixed, StateResponse|OnDelivery|ReportBrokenScreensCommand>
     */
    private function refuse(ScreensStanding $broken): Generator
    {
        if ($this->refusedStops >= self::REFUSED_STOPS_LIMIT) {
            $data = BrokenScreensData::from([
                'agentActorId' => $this->actorId,
                'screens' => $broken->names(),
            ]);

            yield new ReportBrokenScreensCommand($this->artifactId, $data);
            yield new OnDelivery($this->finish(...));

            return;
        }

        $refusal = StateResponse::refuseStop(__('artifacts.prompts.repair.stop', $this->wordsOf($broken)));

        yield $refusal;
        yield new OnDelivery($this->countRefusedStop(...), new Some($refusal));
    }

    /**
     * @return iterable<never>
     */
    private function countRefusedStop(): iterable
    {
        $this->refusedStops++;

        return [];
    }

    /**
     * @return iterable<never>
     */
    private function finish(): iterable
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Takes over what the newest version shows, and ends once nothing is missing or the artifact is gone.
     *
     * @param  string  $artifactId
     * @return list<never>
     */
    private function lookAgain(string $artifactId): array
    {
        if ($artifactId !== $this->artifactId) {
            return [];
        }

        $standing = $this->standing();

        $this->isDone = $standing->filterNot(static fn (ScreensStanding $found): bool => $found->isAllShown())
            ->isEmpty();

        foreach ($standing->filter(static fn (ScreensStanding $found): bool => $found->isBroken()) as $broken) {
            $this->keep($broken->version, $broken->names());
        }

        return [];
    }

    /**
     * Keeps the version and its screens; a newer version starts the refused stops over.
     *
     * @param  int  $version
     * @param  list<string>  $screens
     * @return void
     */
    private function keep(int $version, array $screens): void
    {
        if ($version !== $this->version) {
            $this->refusedStops = 0;
        }

        $this->version = $version;
        $this->screens = $screens;
    }

    /**
     * @return Option<ScreensStanding>
     */
    private function standing(): Option
    {
        return $this->report->standingOf($this->artifactId);
    }

    /**
     * @param  ScreensStanding  $broken
     * @return array<string, string|int>
     */
    private function wordsOf(ScreensStanding $broken): array
    {
        return [
            'artifact' => $broken->number,
            'record' => RecordReference::to(Artifact::class, $this->artifactId)->toText(),
            'version' => $broken->version,
            'screens' => ScreensNotice::brokenTextOf($broken->broken)->get(),
        ];
    }
}
