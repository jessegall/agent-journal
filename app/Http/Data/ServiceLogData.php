<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last lines of one container's log, opened beside the Services list.
 */
#[TypeScript]
final class ServiceLogData extends JournalData
{
    /**
     * @param  list<LogLineData>  $lines
     */
    public function __construct(
        public readonly string $container,
        #[DataCollectionOf(LogLineData::class)]
        public readonly array $lines,
        public readonly string|null $cutNote,
    ) {}
}
