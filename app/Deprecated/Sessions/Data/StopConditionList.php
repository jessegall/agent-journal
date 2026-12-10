<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Data\Attributes\Rules\AtLeastSumOf;
use App\Deprecated\Data\Attributes\Rules\DistinctList;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Sessions\Data\StopCondition;

/**
 * The ordered stop conditions of one start, checked before it starts: at most 16, each within 60 seconds and 64 KiB,
 * all together within the attempt's time, and a writing subagent's always holding clean-worktree.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapName(SnakeCaseMapper::class)]
final class StopConditionList extends Data
{
    public const int DEFAULT_ATTEMPT_SECONDS = 30;

    public const int MOST_CONDITION_SECONDS = 60;

    public const int MOST_ATTEMPT_SECONDS = 120;

    public const int MOST_CONDITIONS = 16;

    public const int SUMMARY_BYTES = 2048;

    /**
     * @param  list<StopCondition>  $conditions
     */
    public function __construct(
        #[DataCollectionOf(StopCondition::class), Max(self::MOST_CONDITIONS), DistinctList('key')]
        public readonly array $conditions,
        #[Between(1, self::MOST_ATTEMPT_SECONDS), AtLeastSumOf('conditions', 'timeout_seconds')]
        public readonly int $attemptSeconds = self::DEFAULT_ATTEMPT_SECONDS,
    ) {}

    /**
     * These conditions as one set, refused when they break the set's limits or one condition's own.
     *
     * @param  list<StopCondition>  $conditions
     */
    public static function of(array $conditions): self
    {
        $set = self::from(['conditions' => $conditions]);

        return self::validateAndCreate($set->toArray());
    }

    public function isEmpty(): bool
    {
        return $this->conditions === [];
    }

    /**
     * Every condition's key with the hash of its definition, in declaration order.
     *
     * @return array<string, string>
     */
    public function definitionHashes(): array
    {
        $hashes = [];

        foreach ($this->conditions as $condition) {
            $hashes[$condition->key] = $condition->definitionDigest();
        }

        return $hashes;
    }
}
