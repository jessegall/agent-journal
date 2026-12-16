<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Request log section: the newest requests the journal served, each with the address of its details, and the
 * labels of their columns.
 */
#[TypeScript]
final class RequestLogData extends JournalData
{
    /**
     * @param  list<RequestLogItemData>  $items
     * @param  string  $timeLabel
     * @param  string  $requestLabel
     * @param  string  $statusLabel
     * @param  string  $durationLabel
     * @param  string  $emptyText
     */
    public function __construct(
        #[DataCollectionOf(RequestLogItemData::class)]
        public readonly array $items,
        public readonly string $timeLabel,
        public readonly string $requestLabel,
        public readonly string $statusLabel,
        public readonly string $durationLabel,
        public readonly string $emptyText,
    ) {}
}
