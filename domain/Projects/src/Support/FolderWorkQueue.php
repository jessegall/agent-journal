<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Dto\FolderWorkCollection;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * The commands of agents for the folders on machines of users, kept a day in the cache under the hash of the key the
 * machine sends. Each is given out once.
 */
final readonly class FolderWorkQueue
{
    /**
     * How long commands and their output are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * How long one change waits for the lock, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    /**
     * After how many seconds without a request a machine is offline.
     */
    private const int SILENT_SECONDS_LIMIT = 15;

    /**
     * How long it sleeps between two looks at a command it follows.
     */
    private const int LOOK_MILLISECONDS = 250;

    public function __construct(private CacheManager $cache) {}

    /**
     * Adds a command for the machine, refused at once while it is offline; gives the command's id.
     *
     * @param  string  $keyDigest
     * @param  string  $actorId
     * @param  string  $command
     * @param  Option<string>  $input  the text the command reads
     * @return string
     */
    public function add(string $keyDigest, string $actorId, string $command, Option $input = new None()): string
    {
        if (! $this->isOnline($keyDigest)) {
            throw ProjectRefused::machineOffline();
        }

        $work = FolderWorkData::from([
            'id' => (string) Str::ulid(),
            'actorId' => $actorId,
            'command' => $command,
            'input' => $input->map(base64_encode(...)),
        ]);

        $this->change(
            $keyDigest,
            static fn (FolderWorkCollection $list): FolderWorkCollection => $list->withWork($work),
        );

        return $work->id;
    }

    /**
     * The next command for the machine, given out this once. The machine runs one at a time, so a command it took
     * before has lost its end.
     *
     * @param  string  $keyDigest
     * @return Option<FolderWorkData>
     */
    public function take(string $keyDigest): Option
    {
        $list = $this->change(
            $keyDigest,
            static fn (FolderWorkCollection $list): FolderWorkCollection => $list->withNextTaken(),
        );

        $this->noteSeen($keyDigest);

        return $list->running();
    }

    /**
     * Keeps what the command printed so far; whether it may go on.
     */
    public function keepOutput(string $keyDigest, string $workId, string $output): bool
    {
        $this->settleAfterSilence($keyDigest);

        foreach ($this->find($keyDigest, $workId) as $work) {
            $this->cache->put(self::outputKey($workId), $output, self::KEPT_SECONDS_LIMIT);

            return ! $work->isStopped && ! $work->isOver();
        }

        return false;
    }

    /**
     * Keeps how the command ended.
     */
    public function end(
        string $keyDigest,
        string $workId,
        int $exitCode,
        bool $isFolderMissing = false,
        bool $isGitTamed = false,
    ): void {
        $this->settleAfterSilence($keyDigest);

        $this->changeOne(
            $keyDigest,
            $workId,
            static fn (FolderWorkData $work): FolderWorkData => $work->ended($exitCode, $isFolderMissing, $isGitTamed),
        );
    }

    /**
     * Marks the command to be ended, which the reply to the machine's next output says.
     */
    public function stop(string $keyDigest, string $workId): void
    {
        $this->changeOne($keyDigest, $workId, static fn (FolderWorkData $work): FolderWorkData => $work->stopped());
    }

    /**
     * The command as it is now; none when the key never had it.
     *
     * @param  string  $keyDigest
     * @param  string  $workId
     * @return Option<FolderWorkData>
     */
    public function find(string $keyDigest, string $workId): Option
    {
        return $this->listOf($keyDigest)->find($workId);
    }

    /**
     * Follows the command until it is over or the seconds are, and gives it as it is then; none when it is gone.
     *
     * @param  string  $keyDigest
     * @param  string  $workId
     * @param  int  $mostSeconds
     * @return Option<FolderWorkData>
     */
    public function follow(string $keyDigest, string $workId, int $mostSeconds): Option
    {
        $looks = intdiv($mostSeconds * 1000, self::LOOK_MILLISECONDS);

        for ($look = 0; $look < $looks; $look++) {
            $work = $this->find($keyDigest, $workId);

            if ($work->filter(static fn (FolderWorkData $found): bool => ! $found->isOver())->isEmpty()) {
                return $work;
            }

            Sleep::for(self::LOOK_MILLISECONDS)->milliseconds();
        }

        return $this->find($keyDigest, $workId);
    }

    /**
     * What the command printed so far, at most its last part; none while it printed nothing.
     *
     * @param  string  $workId
     * @return Option<string>
     */
    public function outputOf(string $workId): Option
    {
        return Option::fromValue($this->cache->get(self::outputKey($workId)));
    }

    /**
     * Whether the machine sent a request a moment ago.
     */
    public function isOnline(string $keyDigest): bool
    {
        return $this->lastSeenAt($keyDigest)->filter(self::isRecent(...))->isDefined();
    }

    /**
     * Whether the machine of the link, where agents may work, is online.
     */
    public function isMachineOnline(ProjectLink $link): bool
    {
        return $link->agents_key_digest->filter($this->isOnline(...))->isDefined();
    }

    /**
     * When the machine last sent a request, in seconds since the epoch.
     *
     * @param  string  $keyDigest
     * @return Option<int>
     */
    public function lastSeenAt(string $keyDigest): Option
    {
        return Option::fromValue($this->cache->get(self::seenKey($keyDigest)))->map(intval(...));
    }

    /**
     * Writes the commands of the key as the change makes them of the ones before, under their lock; gives them back.
     *
     * @param  string  $keyDigest
     * @param  Closure(FolderWorkCollection): FolderWorkCollection  $change
     * @return FolderWorkCollection
     */
    private function change(string $keyDigest, Closure $change): FolderWorkCollection
    {
        return $this->lockOf($keyDigest)->block(
            self::LOCK_SECONDS_LIMIT,
            fn (): FolderWorkCollection => $this->rewrite($keyDigest, $change),
        );
    }

    /**
     * The lock under which the commands of the key are written.
     */
    private function lockOf(string $keyDigest): Lock
    {
        return $this->cache->lock(self::worksKey($keyDigest).':lock', self::LOCK_SECONDS_LIMIT);
    }

    /**
     * Writes the commands of the key as the change makes them; gives them back.
     *
     * @param  string  $keyDigest
     * @param  Closure(FolderWorkCollection): FolderWorkCollection  $change
     * @return FolderWorkCollection
     */
    private function rewrite(string $keyDigest, Closure $change): FolderWorkCollection
    {
        $list = $change($this->listOf($keyDigest));

        $works = array_map(static fn (FolderWorkData $work): array => $work->toArray(), $list->works);

        $this->cache->put(self::worksKey($keyDigest), $works, self::KEPT_SECONDS_LIMIT);

        return $list;
    }

    /**
     * Changes the one command, when the key has it.
     *
     * @param  string  $keyDigest
     * @param  string  $workId
     * @param  Closure(FolderWorkData): FolderWorkData  $change
     */
    private function changeOne(string $keyDigest, string $workId, Closure $change): void
    {
        $this->change(
            $keyDigest,
            static fn (FolderWorkCollection $list): FolderWorkCollection => $list->withChanged($workId, $change),
        );
    }

    /**
     * The commands of the key; those a silent machine left have their last status.
     */
    private function listOf(string $keyDigest): FolderWorkCollection
    {
        $works = $this->cache->get(self::worksKey($keyDigest), []);
        $list = new FolderWorkCollection(array_values(FolderWorkData::collect($works, 'array')));

        if ($this->isOnline($keyDigest)) {
            return $list;
        }

        return $list->left();
    }

    /**
     * Notes that the machine is there. What it left while it was silent keeps the status agents already got, so nothing of
     * it runs later.
     */
    private function settleAfterSilence(string $keyDigest): void
    {
        if (! $this->isOnline($keyDigest)) {
            $this->change($keyDigest, static fn (FolderWorkCollection $list): FolderWorkCollection => $list);
        }

        $this->noteSeen($keyDigest);
    }

    /**
     * Notes that the machine is there now.
     */
    private function noteSeen(string $keyDigest): void
    {
        $this->cache->put(self::seenKey($keyDigest), now()->getTimestamp(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Whether the time is so short ago that the machine counts as there.
     */
    private static function isRecent(int $seenAt): bool
    {
        return now()->getTimestamp() - $seenAt <= self::SILENT_SECONDS_LIMIT;
    }

    /**
     * The cache key of the commands.
     */
    private static function worksKey(string $keyDigest): string
    {
        return "folder-work:{$keyDigest}";
    }

    /**
     * The cache key of when the machine was last seen.
     */
    private static function seenKey(string $keyDigest): string
    {
        return "folder-work-seen:{$keyDigest}";
    }

    /**
     * The cache key of what the command printed.
     */
    private static function outputKey(string $workId): string
    {
        return "folder-work-output:{$workId}";
    }
}
