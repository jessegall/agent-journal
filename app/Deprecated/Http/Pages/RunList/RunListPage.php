<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\RunList;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\RunList\Resolvers\RunListItemsDataResolver;
use App\Deprecated\Processes\Data\RunListItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runs page: the caller's newest fifty process runs, each with the operations its parts ran.
 *
 * @deprecated
 */
#[TypeScript]
final class RunListPage extends PageObject
{
    public const string COMPONENT = 'processes/Index';

    /**
     * @param  ClosureLazy|list<RunListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(RunListItemData::class), DataResolver(RunListItemsDataResolver::class)]
        public readonly ClosureLazy|array $items,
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
