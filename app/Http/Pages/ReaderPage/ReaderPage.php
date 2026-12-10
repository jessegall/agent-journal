<?php

declare(strict_types=1);

namespace App\Http\Pages\ReaderPage;

use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The layout of a record reader, with article content supplied by the page.
 *
 * @deprecated
 */
#[TypeScript]
final class ReaderPage extends Data
{
    /**
     * @param  list<PageLinkData>  $tabs
     */
    public function __construct(
        public readonly string $title,
        public readonly string|null $subtitle,
        public readonly PageActionSetData $actions,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $tabs = [],
    ) {}

    public static function forRecord(string $title, string|null $subtitle = null): self
    {
        return self::from(['title' => $title, 'subtitle' => $subtitle, 'actions' => []]);
    }
}
