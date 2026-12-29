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
use Domain\Terminals\Data\TerminalAgentStartData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use stdClass;

/**
 * Keeps the child agents that wait until their parent's terminal starts them, each once for its run. The terminal gets
 * the start as it gets any command, so one that was opened before an update starts them as well; the command then takes
 * them with its own key.
 */
#[Scoped]
final readonly class LocalAgentQueue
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
     * The table of the waiting child agents.
     */
    private const string TABLE = 'waiting_agents';

    /**
     * How long a child agent waits for the terminal to say it started it before it goes again.
     */
    private const int ANSWER_SECONDS_LIMIT = 30;

    /**
     * The most times one child agent goes to the terminal.
     */
    private const int TRIES_LIMIT = 3;

    private const int CLAIM_LIMIT = 100;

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
     * Has the parent's terminal start the child agent. One command there takes every child agent that waits, so one that
     * joins another needs none of its own.
     */
    public function add(string $parentActorId, string $runId, TerminalAgentStartData $child): void
    {
        $isAwaited = $this->joinsAnother($parentActorId);

        $this->table()->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'run_id' => $runId,
            'parent_actor_id' => $parentActorId,
            'payload' => $this->encrypter->encrypt($child->toArray()),
            'told_at' => CarbonImmutable::now(),
            'created_at' => CarbonImmutable::now(),
        ]);

        if (! $isAwaited) {
            $this->tellTerminal($parentActorId);
        }
    }

    /**
     * Whether another child agent waits for a command the terminal was just told to run. That one is written again as it
     * stands, so a command that takes it at this very moment makes the transaction of the new one start over.
     */
    private function joinsAnother(string $parentActorId): bool
    {
        $written = $this->untakenFor($parentActorId)
            ->where('told_at', '>', $this->lostBefore())
            ->limit(1)
            ->update(['is_taken' => false]);

        return $written === 1;
    }

    /**
     * Gives the child agents that wait for the parent's terminal, each kept until the terminal says it started it; one
     * whose run ended meanwhile, as when it was deleted, never starts. It looks until nothing is left, so one that joined
     * during a look goes along.
     *
     * @param  string  $parentActorId
     * @return list<TerminalAgentStartData>
     */
    public function take(string $parentActorId): array
    {
        $taken = new Collection();

        do {
            $claimed = $this->claim($parentActorId);
            $awaited = $this->awaitedAmong($claimed);
            $taken = $taken->concat($this->handedOver($awaited));
        } while ($claimed->isNotEmpty());

        return $taken->values()->all();
    }

    /**
     * Takes the oldest starts still unclaimed when this terminal writes, in the order they joined the queue.
     *
     * @param  string  $parentActorId
     * @return Collection<int, stdClass>
     */
    private function claim(string $parentActorId): Collection
    {
        $waiting = $this->untakenFor($parentActorId)->select('id')->limit(self::CLAIM_LIMIT);
        $candidates = $waiting->toSql();
        $table = self::TABLE;

        $query = <<<SQL
            update "{$table}" set is_taken = true, told_at = ?
            where id in ({$candidates}) and not is_taken
            returning id, run_id, payload
            SQL;

        $bindings = [CarbonImmutable::now(), ...$waiting->getBindings()];
        /**
         * @var list<stdClass> $claimed
         */
        $claimed = $this->database->select($query, $bindings, useReadPdo: false);

        return collect($claimed)->sortBy('id')->values();
    }

    /**
     * Puts the lost start back in line, unless another did so since it was read.
     */
    private function hasPutBack(stdClass $row): bool
    {
        $putBack = $this->table()->where('id', $row->id)->where('tries', $row->tries)->update([
            'is_taken' => false,
            'tries' => $row->tries + 1,
            'told_at' => CarbonImmutable::now(),
        ]);

        return $putBack === 1;
    }

    /**
     * Lets go of the child agents the terminal says it started, each named by its session.
     *
     * @param  string  $parentActorId
     * @param  list<string>  $sessions
     */
    public function acknowledge(string $parentActorId, array $sessions): void
    {
        $this->waitingFor($parentActorId)->whereIn($this->database->raw('lower(run_id)'), $sessions)->delete();
    }

    /**
     * Whether a local child agent still needs the terminal to report its start.
     */
    public function hasWaiting(string $parentActorId): bool
    {
        return $this->waitingFor($parentActorId)->exists();
    }

    /**
     * Has the terminal start again the child agents whose answer was lost, each at most three times in all, and gives
     * those it gave up on. One whose run called the journal has started, also when its terminal, such as an older one,
     * never confirms it.
     *
     * @param  string  $parentActorId
     * @return list<TerminalAgentStartData>
     */
    public function sendAgainWhenLost(string $parentActorId): array
    {
        // Most polls of a terminal find nothing: they read one index.
        if (! $this->hasWaiting($parentActorId)) {
            return [];
        }

        [$again, $givenUp] = $this->sortLost($parentActorId);

        if ($again !== []) {
            $this->tellTerminal($parentActorId);
        }

        return $givenUp;
    }

    /**
     * Lets go of the child agents that started or were given up on, and puts the other lost ones back in line.
     *
     * @param  string  $parentActorId
     * @return array{list<TerminalAgentStartData>, list<TerminalAgentStartData>} those in line again and those
     *                                                                           given up on
     */
    private function sortLost(string $parentActorId): array
    {
        $before = $this->lostBefore();
        $rows = $this->waitingFor($parentActorId)->get();

        $awaited = $this->awaitedAmong($rows);
        $arrived = $rows->whereNotIn('id', $awaited->pluck('id'));

        $lost = $awaited->filter(
            static fn (stdClass $row): bool => CarbonImmutable::parse($row->told_at)->lte($before),
        );

        [$givenUp, $again] = $lost->partition(static fn (stdClass $row): bool => $row->tries >= self::TRIES_LIMIT);

        $this->table()->whereIn('id', $arrived->concat($givenUp)->pluck('id'))->delete();

        return [$this->startsIn($again->filter($this->hasPutBack(...))), $this->startsIn($givenUp)];
    }

    /**
     * The child agents that still have to start: their run is open and never called the journal. A call that was cut off
     * proves the start as well. They are read together, as many often start at once.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return Collection<int, stdClass>
     */
    private function awaitedAmong(Collection $rows): Collection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $filters = DriverRunFilters::all()->only($rows->pluck('run_id')->values()->all())->open()->withActivity();

        $silentIds = $this->runs->findMany($filters)
            ->reject(static fn (DriverRunContract $open): bool => $open->hasCalled())
            ->map(static fn (DriverRunContract $open): string => $open->id)
            ->values()
            ->all();

        return $rows->whereIn('run_id', array_diff($silentIds, $this->sightings->seenAmong($silentIds)));
    }

    /**
     * What the rows start.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return list<TerminalAgentStartData>
     */
    private function startsIn(Collection $rows): array
    {
        return $rows->map($this->startOf(...))->values()->all();
    }

    /**
     * What the rows start, each without the web when the profile of its agent leaves that out. It is read here, as a
     * new child agent gets its profile only after it was put in line.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return list<TerminalAgentStartData>
     */
    private function handedOver(Collection $rows): array
    {
        $runs = $this->runs->findManyById($rows->pluck('run_id')->values()->all());

        return $rows->map(function (stdClass $row) use ($runs): TerminalAgentStartData {
            $start = $this->startOf($row);
            $opensWeb = $this->webAccess->allowsWeb($runs[$row->run_id]->actorId);

            return $start->withWebFlag($this->providers->of($start->driver)->webFlagWhen($opensWeb));
        })->values()->all();
    }

    /**
     * What the row starts, as it was put in line.
     */
    private function startOf(stdClass $row): TerminalAgentStartData
    {
        return TerminalAgentStartData::from($this->encrypter->decrypt($row->payload));
    }

    /**
     * Has the parent's terminal run the command that takes its waiting child agents.
     */
    private function tellTerminal(string $parentActorId): void
    {
        $start = TerminalProcessStartData::from([
            'process' => (string) Str::ulid(),
            'command' => $this->commandText(),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        // A parent whose terminal closed meanwhile has no waiter; its end already finished the child agent's start.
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
            ->map(static fn (string $installed): string => __('terminals.local_agent_queue.command_text', [
                'installed' => $installed,
            ]))
            ->getOrElse('');

        return $commit.$this->files->get(base_path(self::COMMAND_PATH));
    }

    /**
     * A child agent the terminal was told of before this moment, and that did not start, was lost on its way.
     */
    private function lostBefore(): CarbonImmutable
    {
        return CarbonImmutable::now()->subSeconds(self::ANSWER_SECONDS_LIMIT);
    }

    /**
     * The child agents no command took yet, the oldest first.
     */
    private function untakenFor(string $parentActorId): Builder
    {
        return $this->waitingFor($parentActorId)->where('is_taken', false);
    }

    /**
     * The child agents that wait for the parent's terminal, the oldest first.
     */
    private function waitingFor(string $parentActorId): Builder
    {
        return $this->table()->where('parent_actor_id', $parentActorId)->orderBy('id');
    }

    /**
     * The table of the waiting child agents.
     */
    private function table(): Builder
    {
        return $this->database->table(self::TABLE);
    }
}
