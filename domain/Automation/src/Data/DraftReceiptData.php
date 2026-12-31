<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a tool answers about a draft it made or changed.
 */
final class DraftReceiptData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $version
     * @param  list<string>  $left
     * @param  list<NextTimeData>  $upcomingTriggerTimes
     */
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly array $left,
        #[DataCollectionOf(NextTimeData::class)]
        public readonly array $upcomingTriggerTimes,
    ) {}
}
