<?php

declare(strict_types=1);

namespace App\Http\Pages\RunList;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\RunList\Resolvers\RunRowsResolver;
use App\Processes\Data\RunRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runs page: the caller's newest fifty process runs, each with the operations its parts ran.
 */
#[TypeScript]
final class RunListPage extends PageObject
{
    public const string COMPONENT = 'processes/Index';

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

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
