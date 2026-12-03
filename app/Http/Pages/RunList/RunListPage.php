<?php

declare(strict_types=1);

namespace App\Http\Pages\RunList;

use App\Http\Pages\Attributes\Resolver;
use App\Processes\Data\RunRowData;
use App\Http\Pages\RunList\Resolvers\RunRowsResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runs page: the caller's newest fifty process runs, each with the operations its parts ran.
 */
#[TypeScript]
final class RunListPage extends Data
{
    /**
     * @param  list<RunRowData>  $runs
     */
    public function __construct(
        #[DataCollectionOf(RunRowData::class), Resolver(RunRowsResolver::class)]
        public readonly array $runs,
    ) {}
    public function title(): string
    {
        return 'Runs';
    }
}
