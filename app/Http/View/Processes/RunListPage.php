<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Http\Pages\Attributes\Resolver;
use App\Processes\Resolvers\OwnRunsResolver;
use App\Processes\Resources\RunRowData;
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
        #[DataCollectionOf(RunRowData::class), Resolver(OwnRunsResolver::class)]
        public readonly array $runs,
    ) {}
}
