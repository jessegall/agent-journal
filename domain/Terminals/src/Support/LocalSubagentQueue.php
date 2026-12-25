<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\RunSightingLog;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Domain\Terminals\Data\TerminalSubagentStartData;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use stdClass;

/**
 * Keeps the subagents that wait until their parent's terminal starts them, each once for its run. The terminal gets the
 * start as it gets any command, so one that was opened before an update starts them as well; the command then takes
 * them with its own key.
 */
final readonly class LocalSubagentQueue
{
    /**
     * The command the terminal runs.
     */
    private const string COMMAND_PATH = 'domain/Terminals/resources/terminal/run-subagents.sh';

    /**
     * The length of the key the command reports its start and end with.
     */
    private const int KEY_LENGTH = 64;

    /**
     * The table of the waiting subagents.
     */
    private const string TABLE = 'waiting_subagents';

    /**
     * How long a subagent waits for the terminal to say it started it before it goes again.
     */
    private const int ANSWER_SECONDS_LIMIT = 30;

    /**
     * The most times one subagent goes to the terminal.
     */
    private const int TRIES_LIMIT = 3;

    public function __construct(
        private ConnectionInterface $database,
        private Encrypter $encrypter,
        private JournalFilesystem $files,
        private TerminalProcessQueue $processes,
        private DriverRunStore $runs,
        private ShellSegmentWriter $segments,
        private UpdateFolder $updates,
        private RunSightingLog $sightings,
        private WebAccessReader $webAccess,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Has the parent's terminal start the subagent.
     */
    public function add(string $parentActorId, string $runId, TerminalSubagentStartData $subagent): void
    {
        $this->table()->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'run_id' => $runId,
            'parent_actor_id' => $parentActorId,
            'payload' => $this->encrypter->encrypt($subagent->toArray()),
            'told_at' => CarbonImmutable::now(),
            'created_at' => CarbonImmutable::now(),
        ]);

        $this->tellTerminal($parentActorId);
    }

    /**
     * Gives the subagents that wait for the parent's terminal, each kept until the terminal says it started it; one
     * whose run ended meanwhile, as when it was deleted, never starts.
     *
     * @param  string  $parentActorId
     * @return list<TerminalSubagentStartData>
     */
    public function take(string $parentActorId): array
    {
        return $this->database->transaction(function () use ($parentActorId): array {
            $waiting = $this->waitingFor($parentActorId)->where('is_taken', false)->lockForUpdate()->get();

            $this->table()->whereIn('id', $waiting->pluck('id'))->update([
                'is_taken' => true,
                'told_at' => CarbonImmutable::now(),
            ]);

            return $this->handedOver($waiting->filter($this->isAwaited(...)));
        });
    }

    /**
     * Lets go of the subagents the terminal says it started, each named by its session.
     *
     * @param  string  $parentActorId
     * @param  list<string>  $sessions
     */
    public function acknowledge(string $parentActorId, array $sessions): void
    {
        $this->waitingFor($parentActorId)->whereIn($this->database->raw('lower(run_id)'), $sessions)->delete();
    }

    /**
     * Whether a local subagent still needs the terminal to report its start.
     */
    public function hasWaiting(string $parentActorId): bool
    {
        return $this->waitingFor($parentActorId)->exists();
    }

    /**
     * Has the terminal start again the subagents whose answer was lost, each at most three times in all, and gives those
     * it gave up on. One whose run called the journal has started, also when its terminal, such as an older one, never
     * confirms it.
     *
     * @param  string  $parentActorId
     * @return list<TerminalSubagentStartData>
     */
    public function sendAgainWhenLost(string $parentActorId): array
    {
        // Most polls of a terminal find nothing: they read one index and take no lock.
        if (! $this->hasWaiting($parentActorId)) {
            return [];
        }

        [$again, $givenUp] = $this->database->transaction(fn (): array => $this->sortLost($parentActorId));

        if ($again !== []) {
            $this->tellTerminal($parentActorId);
        }

        return $givenUp;
    }

    /**
     * Lets go of the subagents that started or were given up on, and puts the other lost ones back in line.
     *
     * @param  string  $parentActorId
     * @return array{list<TerminalSubagentStartData>, list<TerminalSubagentStartData>} those in line again and those
     *                                                                                 given up on
     */
    private function sortLost(string $parentActorId): array
    {
        $before = CarbonImmutable::now()->subSeconds(self::ANSWER_SECONDS_LIMIT);
        $rows = $this->waitingFor($parentActorId)->lockForUpdate()->get();

        [$awaited, $arrived] = $rows->partition($this->isAwaited(...));

        $lost = $awaited->filter(
            static fn (stdClass $row): bool => CarbonImmutable::parse($row->told_at)->lte($before),
        );

        [$givenUp, $again] = $lost->partition(static fn (stdClass $row): bool => $row->tries >= self::TRIES_LIMIT);

        $this->table()->whereIn('id', $arrived->concat($givenUp)->pluck('id'))->delete();

        $this->table()->whereIn('id', $again->pluck('id'))->update([
            'is_taken' => false,
            'tries' => $this->database->raw('tries + 1'),
            'told_at' => CarbonImmutable::now(),
        ]);

        return [$this->startsIn($again), $this->startsIn($givenUp)];
    }

    /**
     * Whether the subagent still has to start: its run is open and never called the journal. A call that was cut off
     * proves the start as well.
     */
    private function isAwaited(stdClass $row): bool
    {
        $filters = DriverRunFilters::all()->only($row->run_id)->open()->withActivity();

        return $this->runs->findFirst($filters)
            ->filterNot(fn (DriverRunContract $open): bool => $open->hasCalled() || $this->sightings->hasSeen($open->id))
            ->isDefined();
    }

    /**
     * What the rows start.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return list<TerminalSubagentStartData>
     */
    private function startsIn(Collection $rows): array
    {
        return $rows->map($this->startOf(...))->values()->all();
    }

    /**
     * What the rows start, each without the web when the profile of its agent leaves that out. It is read here, as a
     * new subagent gets its profile only after it was put in line.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return list<TerminalSubagentStartData>
     */
    private function handedOver(Collection $rows): array
    {
        $runs = $this->runs->findManyById($rows->pluck('run_id')->values()->all());

        return $rows->map(function (stdClass $row) use ($runs): TerminalSubagentStartData {
            $start = $this->startOf($row);
            $opensWeb = $this->webAccess->allowsWeb($runs[$row->run_id]->actorId);

            return $start->withWebFlag($this->providers->of($start->driver)->webFlagWhen($opensWeb));
        })->values()->all();
    }

    /**
     * What the row starts, as it was put in line.
     */
    private function startOf(stdClass $row): TerminalSubagentStartData
    {
        return TerminalSubagentStartData::from($this->encrypter->decrypt($row->payload));
    }

    /**
     * Has the parent's terminal run the command that takes its waiting subagents.
     */
    private function tellTerminal(string $parentActorId): void
    {
        $start = TerminalProcessStartData::from([
            'process' => (string) Str::ulid(),
            'command' => $this->commandText(),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        // A parent whose terminal closed meanwhile has no waiter; its end already finished the subagent's start.
        foreach ($this->runs->findFirst(DriverRunFilters::byActors($parentActorId)->open()) as $run) {
            $this->segments->registerProcess($parentActorId, $start->process, $start->command, $start->key);

            $this->processes->addStart($run->id, $start);
        }
    }

    /**
     * The command the terminal runs, with the version of the journal command that belongs to this journal.
     */
    private function commandText(): string
    {
        $commit = $this->updates->status()->installed
            ->map(static fn (string $installed): string => "JOURNAL_RUNS_COMMIT={$installed}\n")
            ->getOrElse('');

        return $commit.$this->files->get(base_path(self::COMMAND_PATH));
    }

    /**
     * The subagents that wait for the parent's terminal, the oldest first.
     */
    private function waitingFor(string $parentActorId): Builder
    {
        return $this->table()->where('parent_actor_id', $parentActorId)->orderBy('id');
    }

    /**
     * The table of the waiting subagents.
     */
    private function table(): Builder
    {
        return $this->database->table(self::TABLE);
    }
}
