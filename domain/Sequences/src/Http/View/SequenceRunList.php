<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The runs list: the actors that follow runs, the one whose runs are shown, and a page of those runs.
 */
#[TypeScript]
final class SequenceRunList extends Data
{
    /**
     * @param  list<RunFollower>  $followers
     * @param  list<SequenceRunRow>  $runs
     */
    public function __construct(
        #[DataCollectionOf(RunFollower::class)]
        public readonly array $followers,
        public readonly string|null $follower,
        #[DataCollectionOf(SequenceRunRow::class)]
        public readonly array $runs,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}
}
