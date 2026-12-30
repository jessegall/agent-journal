<?php

declare(strict_types=1);

namespace Domain\Memory\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryRootState;

/**
 * When an agent is asked to go through its permanent memories: from the number the user set on, after a compaction, and
 * once it holds more than that, each time it keeps one.
 */
final readonly class PermanentReview
{
    public function __construct(private Settings $settings) {}

    /**
     * How many permanent memories the agent holds.
     */
    public function countOf(string $actorId): int
    {
        return Memory::query()->forActor($actorId)->permanent()->count();
    }

    /**
     * The number of permanent memories from which the agent is asked to go through them.
     */
    public function reviewFrom(): int
    {
        return $this->settings->numberOf(MemoryRootState::PERMANENT_REVIEW_FROM);
    }

    /**
     * The note that asks the agent to go through its permanent memories, once it holds more than the number the user set
     * and the memory it saved is permanent; none before that.
     *
     * @param  MemoryResource  $memory
     * @return Option<string>
     */
    public function noteAfterSaving(MemoryResource $memory): Option
    {
        if ($memory->status->isNot(MemoryStatus::Permanent)) {
            return new None();
        }

        $count = $this->countOf($memory->actorId);

        if ($count <= $this->reviewFrom()) {
            return new None();
        }

        return new Some(self::reviewPrompt($count));
    }

    /**
     * The note that asks to go through this many permanent memories.
     */
    private static function reviewPrompt(int $count): string
    {
        return __('memory.prompts.review_permanent', ['count' => $count]);
    }
}
