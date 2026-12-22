<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The findings of a check in one file.
 */
#[TypeScript]
final class PluginFindingFileData extends JournalData
{
    /**
     * @param  string  $path
     * @param  list<PluginFindingData>  $findings
     */
    public function __construct(
        public readonly string $path,
        #[DataCollectionOf(PluginFindingData::class)]
        public readonly array $findings,
    ) {}
}
