<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Data\CopyWishData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps what the copies of child agents on users' machines hold, which of them are to be removed and which somebody
 * asked to remove before a look.
 */
#[Scoped]
final readonly class MachineCopyLog
{
    /**
     * How long a look at a copy counts. A machine that is off longer has to look again.
     */
    private const int STATE_MINUTES = 20;

    /**
     * How long after a look a machine is asked to look again, as commits get merged without a change in the copy.
     */
    private const int LOOK_MINUTES = 10;

    /**
     * How long a machine that is off has to remove a copy.
     */
    private const int REMOVAL_DAYS = 7;

    /**
     * How long a copy somebody asked to remove waits for a look.
     */
    private const int WISH_DAYS = 30;

    /**
     * The cache key of the branches a machine gets in its round of every minute.
     */
    private const string WANTED_KEY = 'machine-copy-wanted';

    /**
     * How long it is known that a copy is gone, so nobody waits for a look at it.
     */
    private const int GONE_DAYS = 30;

    /**
     * How long a kept copy is listed after the last look at it.
     */
    private const int KEPT_DAYS = 7;

    public function __construct(private Repository $cache) {}

    /**
     * Notes that the copy of an agent that is gone stays, as it holds work.
     */
    public function noteKept(string $ownerId, string $branch, string $agentActorId): void
    {
        $kept = [
            ...$this->keptOf($ownerId),
            $branch => $agentActorId,
        ];

        $this->cache->put(self::keptKeyOf($ownerId), $kept, now()->addDays(self::KEPT_DAYS));
    }

    /**
     * Forgets that the copy on the branch is kept.
     */
    public function dropKept(string $ownerId, string $branch): void
    {
        $kept = $this->keptOf($ownerId);

        if (! isset($kept[$branch])) {
            return;
        }

        unset($kept[$branch]);

        $this->cache->put(self::keptKeyOf($ownerId), $kept, now()->addDays(self::KEPT_DAYS));
    }

    /**
     * The agents whose kept copies the owner's machines hold, by the branch of each.
     *
     * @param  string  $ownerId
     * @return array<string, string>
     */
    public function keptOf(string $ownerId): array
    {
        return $this->cache->get(self::keptKeyOf($ownerId), []);
    }

    /**
     * Notes what the copy on the branch holds.
     */
    public function noteState(string $branch, CopyStateData $state): void
    {
        $this->cache->put(self::stateKeyOf($branch), $state->toJson(), now()->addMinutes(self::STATE_MINUTES));
        $this->cache->put(self::lookKeyOf($branch), true, now()->addMinutes(self::LOOK_MINUTES));
    }

    /**
     * Forgets what the last look at the copy on the branch found.
     */
    public function dropState(string $branch): void
    {
        $this->cache->forget(self::stateKeyOf($branch));
    }

    /**
     * What the copy on the branch holds; none when no machine looked lately.
     *
     * @param  string  $branch
     * @return Option<CopyStateData>
     */
    public function stateOf(string $branch): Option
    {
        return Option::fromValue($this->cache->get(self::stateKeyOf($branch)))->map(CopyStateData::from(?));
    }

    /**
     * Whether a machine is to look at the copy on the branch now.
     */
    public function needsLook(string $branch): bool
    {
        return ! $this->cache->has(self::lookKeyOf($branch));
    }

    /**
     * Notes that somebody asked to remove the copy, which is looked at first.
     */
    public function noteWish(string $branch, CopyWishData $wish): void
    {
        $this->cache->put(self::wishKeyOf($branch), $wish->toJson(), now()->addDays(self::WISH_DAYS));

        $this->want($branch);
    }

    /**
     * Who asked to remove the copy on the branch, and what may be lost; none when nobody did.
     *
     * @param  string  $branch
     * @return Option<CopyWishData>
     */
    public function wishOf(string $branch): Option
    {
        return Option::fromValue($this->cache->get(self::wishKeyOf($branch)))->map(CopyWishData::from(?));
    }

    /**
     * Forgets that somebody asked to remove the copy on the branch.
     */
    public function dropWish(string $branch): void
    {
        $this->cache->forget(self::wishKeyOf($branch));
    }

    /**
     * The branches of the copies somebody asked to remove or that are to be removed, of every owner.
     *
     * @return list<string>
     */
    public function wantedBranches(): array
    {
        $noted = $this->cache->get(self::WANTED_KEY, []);

        $wanted = array_values(array_filter(
            $noted,
            fn (string $branch): bool => $this->wishOf($branch)->isDefined() || $this->removalOf($branch)->isDefined(),
        ));

        if ($wanted !== $noted) {
            $this->cache->put(self::WANTED_KEY, $wanted, now()->addDays(self::WISH_DAYS));
        }

        return $wanted;
    }

    /**
     * Notes that the copy is to be removed.
     */
    public function noteRemoval(CopyRemovalData $removal): void
    {
        $key = self::removalKeyOf($removal->branch);

        $this->cache->put($key, $removal->toJson(), now()->addDays(self::REMOVAL_DAYS));

        $this->want($removal->branch);
    }

    /**
     * The removal of the copy on the branch that a machine has to do; none when it stays.
     *
     * @param  string  $branch
     * @return Option<CopyRemovalData>
     */
    public function removalOf(string $branch): Option
    {
        return Option::fromValue($this->cache->get(self::removalKeyOf($branch)))->map(CopyRemovalData::from(?));
    }

    /**
     * Forgets the removal of the copy on the branch, which held something new when a machine was about to remove it.
     */
    public function dropRemoval(string $branch): void
    {
        $this->cache->forget(self::removalKeyOf($branch));
    }

    /**
     * Forgets the removal of the copy on the branch, as its child agent works again; one by force stays.
     */
    public function dropRemovalUnlessForced(string $branch): void
    {
        foreach ($this->removalOf($branch) as $removal) {
            if (! $removal->isForced) {
                $this->dropRemoval($branch);
            }
        }
    }

    /**
     * Notes that a machine removed the copy on the branch.
     */
    public function noteGone(string $branch): void
    {
        $this->cache->forget(self::stateKeyOf($branch));
        $this->cache->forget(self::lookKeyOf($branch));
        $this->cache->put(self::goneKeyOf($branch), true, now()->addDays(self::GONE_DAYS));

        $this->dropRemoval($branch);
        $this->dropWish($branch);
    }

    /**
     * Notes that a machine has a copy on each of the branches, also where an earlier one was removed.
     *
     * @param  list<string>  $branches
     */
    public function noteFound(array $branches): void
    {
        $this->cache->deleteMultiple(array_map(self::goneKeyOf(...), $branches));
    }

    /**
     * Whether the copy on the branch was removed, and no machine has a new one since.
     */
    public function isGone(string $branch): bool
    {
        return $this->cache->has(self::goneKeyOf($branch));
    }

    /**
     * Notes that machines get the branch in their round of every minute.
     */
    private function want(string $branch): void
    {
        $wanted = array_values(array_unique([...$this->cache->get(self::WANTED_KEY, []), $branch]));

        $this->cache->put(self::WANTED_KEY, $wanted, now()->addDays(self::WISH_DAYS));
    }

    /**
     * The cache key of the wish to remove the copy on the branch.
     */
    private static function wishKeyOf(string $branch): string
    {
        return "machine-copy-wish:{$branch}";
    }

    /**
     * The cache key of what the copy on the branch holds.
     */
    private static function stateKeyOf(string $branch): string
    {
        return "machine-copy-state:{$branch}";
    }

    /**
     * The cache key that says a machine looked at the copy on the branch a short while ago.
     */
    private static function lookKeyOf(string $branch): string
    {
        return "machine-copy-look:{$branch}";
    }

    /**
     * The cache key that says the copy on the branch was removed.
     */
    private static function goneKeyOf(string $branch): string
    {
        return "machine-copy-gone:{$branch}";
    }

    /**
     * The cache key of the kept copies of the owner.
     */
    private static function keptKeyOf(string $ownerId): string
    {
        return "machine-copy-kept:{$ownerId}";
    }

    /**
     * The cache key of the removal of the copy on the branch.
     */
    private static function removalKeyOf(string $branch): string
    {
        return "machine-copy-removal:{$branch}";
    }
}
