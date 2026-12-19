<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $cutNote
     */
    public function __construct(
        public readonly string $container,
        #[DataCollectionOf(LogLineData::class)]
        public readonly array $lines,
        public readonly Option $cutNote = new None(),
    ) {}
}
