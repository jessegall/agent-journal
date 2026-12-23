<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use Closure;
use Domain\Terminals\Data\TerminalSubagentStartData;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * Keeps the subagents that wait until their parent's terminal starts them. The terminal gets the start as it gets any
 * command, so one that was opened before an update starts them as well; the command then takes them with its own key.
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
     * How long a subagent waits for a terminal, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * How long one change waits for the lock, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    /**
     * How long a subagent given to the terminal waits for the terminal to say it started it before it goes again.
     */
    private const int LENT_SECONDS_LIMIT = 30;

    /**
     * The most times one subagent goes to the terminal.
     */
    private const int SENDS_LIMIT = 3;

    public function __construct(
        private CacheManager $cache,
        private JournalFilesystem $files,
        private TerminalProcessQueue $processes,
        private DriverRunStore $runs,
        private ShellSegmentWriter $segments,
    ) {}

    /**
     * Has the parent's terminal start the subagent.
     */
    public function add(string $parentActorId, TerminalSubagentStartData $subagent): void
    {
        $this->locked($parentActorId, function (string $key) use ($subagent): void {
            $this->cache->put($key, [...$this->cache->get($key, []), $subagent->toArray()], self::KEPT_SECONDS_LIMIT);
        });

        $this->tellTerminal($parentActorId);
    }

    /**
     * Gives the subagents that wait for the parent's terminal, each lent until the terminal says it started it.
     *
     * @param  string  $parentActorId
     * @return list<TerminalSubagentStartData>
     */
    public function take(string $parentActorId): array
    {
        $waiting = [];

        $this->locked($parentActorId, function (string $key) use (&$waiting): void {
            $waiting = $this->cache->pull($key, []);
            $lent = $this->cache->get("{$key}:lent", []);

            foreach ($waiting as $values) {
                $lent[$values['session']] = [
                    'at' => Date::now()->getTimestamp(),
                    'times' => ($lent[$values['session']]['times'] ?? 0) + 1,
                    'values' => $values,
                ];
            }

            $this->cache->put("{$key}:lent", $lent, self::KEPT_SECONDS_LIMIT);
        });

        return array_map(TerminalSubagentStartData::from(...), $waiting);
    }

    /**
     * Lets go of the subagents the terminal says it started.
     *
     * @param  string  $parentActorId
     * @param  list<string>  $sessions
     */
    public function acknowledge(string $parentActorId, array $sessions): void
    {
        $this->locked($parentActorId, function (string $key) use ($sessions): void {
            $lent = array_diff_key($this->cache->get("{$key}:lent", []), array_flip($sessions));

            $this->cache->put("{$key}:lent", $lent, self::KEPT_SECONDS_LIMIT);
        });
    }

    /**
     * Has the terminal start again the subagents whose answer was lost, each at most three times in all, and gives those
     * it gave up on. One whose run reported anything has started, also when
     * its terminal, such as an older one, never confirms it.
     *
     * @param  string  $parentActorId
     * @return list<TerminalSubagentStartData>
     */
    public function sendAgainWhenLost(string $parentActorId): array
    {
        $again = [];
        $givenUp = [];

        $this->locked($parentActorId, function (string $key) use (&$again, &$givenUp): void {
            $lent = array_filter($this->cache->get("{$key}:lent", []), $this->isAwaited(...));
            $before = Date::now()->getTimestamp() - self::LENT_SECONDS_LIMIT;
            $lost = array_filter($lent, static fn (array $given): bool => $given['at'] <= $before);
            $again = array_values(array_filter($lost, static fn (array $given): bool => $given['times'] < self::SENDS_LIMIT));
            $givenUp = array_values(array_filter($lost, static fn (array $given): bool => $given['times'] >= self::SENDS_LIMIT));

            $kept = array_diff_key($lent, array_flip(array_column(array_column($givenUp, 'values'), 'session')));

            foreach ($again as $given) {
                $kept[$given['values']['session']]['at'] = Date::now()->getTimestamp();
            }

            $this->cache->put("{$key}:lent", $kept, self::KEPT_SECONDS_LIMIT);
            $this->cache->put($key, [...$this->cache->get($key, []), ...array_column($again, 'values')], self::KEPT_SECONDS_LIMIT);
        });

        if ($again !== []) {
            $this->tellTerminal($parentActorId);
        }

        return array_map(TerminalSubagentStartData::from(...), array_column($givenUp, 'values'));
    }

    /**
     * Whether the subagent still has to start: its run is open and has reported nothing yet.
     *
     * @param  array{values: array{token: string}}  $given
     * @return bool
     */
    private function isAwaited(array $given): bool
    {
        $run = $this->runs->openRunWithToken($given['values']['token']);

        return $run->filterNot(static fn (DriverRun $open): bool => $open->hasReported())->isDefined();
    }

    /**
     * Has the parent's terminal run the command that takes its waiting subagents.
     */
    private function tellTerminal(string $parentActorId): void
    {
        $start = TerminalProcessStartData::from([
            'process' => (string) Str::ulid(),
            'command' => $this->files->get(base_path(self::COMMAND_PATH)),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        // A parent whose terminal closed meanwhile has no waiter; its end already finished the subagent's start.
        foreach ($this->runs->openRunOfActor($parentActorId) as $run) {
            $this->segments->registerProcess($parentActorId, $start->process, $start->command, $start->key);

            $this->processes->addStart($run->id, $start);
        }
    }

    /**
     * Does the work on the key of the parent's waiting subagents under its lock.
     *
     * @param  string  $parentActorId
     * @param  Closure(string): void  $work
     */
    private function locked(string $parentActorId, Closure $work): void
    {
        $key = "terminal-subagents:{$parentActorId}";

        $this->cache->lock("{$key}:lock", self::LOCK_SECONDS_LIMIT)
            ->block(self::LOCK_SECONDS_LIMIT, static fn (): mixed => $work($key));
    }
}
