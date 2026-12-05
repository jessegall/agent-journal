<?php

declare(strict_types=1);

namespace App\Http\Pages\RunList;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\RunList\Resolvers\RunListItemsResolver;
use App\Processes\Data\RunListItemData;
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
     * @param  list<RunListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(RunListItemData::class), Resolver(RunListItemsResolver::class)]
        public readonly array $items,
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
