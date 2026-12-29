<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Utils\Contracts\SharedSignals;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonInterface;
use Closure;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Dto\FolderWorkCollection;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Str;
use Illuminate\Container\Attributes\Scoped;

/**
 * The commands of agents for the folders on machines of users, kept a day in the cache under the hash of the key the
 * machine sends. Each is given out once.
 */
#[Scoped]
final readonly class FolderWorkQueue
{
    /**
     * How long commands and their output are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    /**
     * After how many seconds without a request a machine is offline.
     */
    private const int SILENT_SECONDS_LIMIT = 15;

    public function __construct(
        private CacheManager $cache,
        private SharedValues $works,
        private SharedSignals $signals,
    ) {}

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
     * Takes the command back when no machine has started it.
     */
    public function withdraw(string $keyDigest, string $workId): void
    {
        $this->changeOne($keyDigest, $workId, static fn (FolderWorkData $work): FolderWorkData => $work->withdrawn());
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
        $until = now()->addSeconds($mostSeconds);
        $work = $this->find($keyDigest, $workId);

        while (self::isPending($work) && now()->lessThan($until)) {
            $this->signals->wait(self::overKey($workId), $this->secondsToWait($keyDigest, $until));

            $work = $this->find($keyDigest, $workId);
        }

        return $work;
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
     * Whether the machine where agents may work is online, by the digest of its key; not when it has none.
     *
     * @param  Option<string>  $keyDigest
     * @return bool
     */
    public function isMachineOnline(Option $keyDigest = new None()): bool
    {
        return $keyDigest->filter($this->isOnline(...))->isDefined();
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
     * Writes the commands of the key as the change makes them of those that stand there; gives them back.
     *
     * @param  string  $keyDigest
     * @param  Closure(FolderWorkCollection): FolderWorkCollection  $change
     * @return FolderWorkCollection
     */
    private function change(string $keyDigest, Closure $change): FolderWorkCollection
    {
        $overIds = [];

        $works = $this->works->change(
            self::worksKey($keyDigest),
            self::KEPT_SECONDS_LIMIT,
            function (array $works) use ($keyDigest, $change, &$overIds): array {
                $before = $this->shownNow($keyDigest, $works);
                $changed = $change($before);
                $overIds = $changed->idsOverSince($before);

                return self::storedFormOf($changed);
            },
        );

        foreach ($overIds as $workId) {
            $this->signals->ring(self::overKey($workId), self::KEPT_SECONDS_LIMIT);
        }

        return self::collectionOf($works);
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
        return $this->shownNow($keyDigest, $this->works->read(self::worksKey($keyDigest)));
    }

    /**
     * The stored commands as they count now: those a silent machine left have their last status.
     *
     * @param  string  $keyDigest
     * @param  array<array-key, mixed>  $works
     * @return FolderWorkCollection
     */
    private function shownNow(string $keyDigest, array $works): FolderWorkCollection
    {
        $list = self::collectionOf($works);

        if ($this->isOnline($keyDigest)) {
            return $list;
        }

        return $list->left();
    }

    /**
     * The commands of their stored form.
     *
     * @param  array<array-key, mixed>  $works
     * @return FolderWorkCollection
     */
    private static function collectionOf(array $works): FolderWorkCollection
    {
        return new FolderWorkCollection(array_values(FolderWorkData::collect($works, 'array')));
    }

    /**
     * The commands as they are stored.
     *
     * @param  FolderWorkCollection  $list
     * @return list<array<string, mixed>>
     */
    private static function storedFormOf(FolderWorkCollection $list): array
    {
        return array_map(static fn (FolderWorkData $work): array => $work->toArray(), $list->works);
    }

    /**
     * Notes that the machine is there. What it left while it was silent keeps the status agents already got, so
     * nothing of it runs later.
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
     * How long one wait for the end of a command lasts at most: until the given time, or until the machine counts as
     * silent, which no request says.
     */
    private function secondsToWait(string $keyDigest, CarbonInterface $until): int
    {
        $untilSilent = $this->lastSeenAt($keyDigest)
            ->map(static fn (int $seenAt): int => $seenAt + self::SILENT_SECONDS_LIMIT + 1 - now()->getTimestamp())
            ->getOrElse(1);

        $untilDone = (int) ceil(now()->diffInSeconds($until));

        return max(1, min($untilDone, $untilSilent));
    }

    /**
     * Whether the command is there and not over.
     *
     * @param  Option<FolderWorkData>  $work
     * @return bool
     */
    private static function isPending(Option $work = new None()): bool
    {
        return $work->filterNot(static fn (FolderWorkData $found): bool => $found->isOver())->isDefined();
    }

    /**
     * The key of the signal that the command is over.
     */
    private static function overKey(string $workId): string
    {
        return "folder-work-over:{$workId}";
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
