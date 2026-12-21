<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Files\JournalFilesystem;
use Closure;
use Domain\Terminals\Data\TerminalSubagentStartData;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Str;

/**
 * Keeps the subagents that wait until their parent's terminal starts them. The terminal is told as it is told of any
 * command, so one that was opened before an update starts them as well; the command then takes them with its own key.
 */
final readonly class LocalSubagentQueue
{
    /**
     * The command the terminal runs.
     */
    private const string COMMAND_PATH = 'domain/Terminals/resources/terminal/run-subagents.sh';

    /**
     * The length of the key the command would report its output with, which nobody reads.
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

    public function __construct(
        private CacheManager $cache,
        private JournalFilesystem $files,
        private TerminalProcessQueue $processes,
    ) {}

    /**
     * Has the parent's terminal start the subagent.
     */
    public function add(string $parentActorId, TerminalSubagentStartData $subagent): void
    {
        $this->locked($parentActorId, function (string $key) use ($subagent): void {
            $this->cache->put($key, [...$this->cache->get($key, []), $subagent->toArray()], self::KEPT_SECONDS_LIMIT);
        });

        $this->processes->addStart($parentActorId, TerminalProcessStartData::from([
            'process' => (string) Str::ulid(),
            'command' => $this->files->get(base_path(self::COMMAND_PATH)),
            'key' => Str::random(self::KEY_LENGTH),
        ]));
    }

    /**
     * Takes the subagents that wait for the parent's terminal, each given once.
     *
     * @param  string  $parentActorId
     * @return list<TerminalSubagentStartData>
     */
    public function take(string $parentActorId): array
    {
        $waiting = [];

        $this->locked($parentActorId, function (string $key) use (&$waiting): void {
            $waiting = $this->cache->pull($key, []);
        });

        return array_map(TerminalSubagentStartData::from(...), $waiting);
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
