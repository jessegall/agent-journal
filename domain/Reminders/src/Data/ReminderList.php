<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the calling actor's reminders, open ones first by due time, with how many pages there are in all.
 */
#[TypeScript]
final class ReminderList extends Data
{
    public readonly int $lastPage;

    /**
     * @param  list<ReminderCard>  $cards
     */
    public function __construct(
        #[DataCollectionOf(ReminderCard::class)]
        public readonly array $cards,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
    ) {
        $this->lastPage = max(1, (int) ceil($total / $perPage));
    }
}
