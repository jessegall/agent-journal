<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\Contracts\ScrollMetadataProvider;
use Illuminate\Contracts\Pagination\Paginator;
use Inertia\ProvidesScrollMetadata;
use Inertia\ScrollMetadata;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a long list of reader lines under its title, which grows by a page as the reader scrolls.
 */
#[TypeScript]
final class ScrollListData extends JournalData implements ScrollMetadataProvider
{
    /**
     * @param  string  $title
     * @param  list<ReaderLineData>  $items
     * @param  ProvidesScrollMetadata  $scroll
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $items,
        #[Hidden]
        public readonly ProvidesScrollMetadata $scroll,
    ) {}

    /**
     * The lines of one page of a paginated read, with the pages before and after it.
     *
     * @param  string  $title
     * @param  Paginator<int, ReaderLineData>  $page
     * @return self
     */
    public static function ofPage(string $title, Paginator $page): self
    {
        $items = array_values($page->items());
        $scroll = ScrollMetadata::fromPaginator($page);

        return new self($title, $items, $scroll);
    }

    /**
     * Where the page sits among the others, for Inertia's infinite scroll.
     */
    #[Override]
    public function scroll(): ProvidesScrollMetadata
    {
        return $this->scroll;
    }
}
