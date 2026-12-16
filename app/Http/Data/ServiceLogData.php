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
     * @param  string  $container
     * @param  list<LogLineData>  $lines
     * @param  string|null  $cutNote
     */
    public function __construct(
        public readonly string $container,
        #[DataCollectionOf(LogLineData::class)]
        public readonly array $lines,
        public readonly string|null $cutNote = null,
    ) {}
}
