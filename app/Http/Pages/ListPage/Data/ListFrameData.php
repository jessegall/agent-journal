<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What frames a list and stays while it is paged, searched or filtered: title, actions, views, note, empty and start
 * notices, row and reader components and creation forms.
 *
 * @deprecated
 */
#[TypeScript]
final class ListFrameData extends Data
{
    /**
     * @param  list<PageLinkData>  $views
     * @param  list<FormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        public readonly PageActionSetData $actions,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $views,
        public readonly string|null $note,
        public readonly PageNoticeData $empty,
        public readonly PageNoticeData|Optional $start,
        public readonly PageComponentData|Optional $itemComponent,
        public readonly PageComponentData|Optional $slotComponent,
        #[DataCollectionOf(FormData::class)]
        public readonly array $forms,
    ) {}
}
