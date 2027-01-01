<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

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
 * One page of the table of what agents do, which grows by a page as the reader scrolls.
 */
#[TypeScript]
final class AgentActivityData extends JournalData implements ScrollMetadataProvider
{
    /**
     * @param  list<AgentActivityRowData>  $items
     * @param  ProvidesScrollMetadata  $scroll
     */
    public function __construct(
        #[DataCollectionOf(AgentActivityRowData::class)]
        public readonly array $items,
        #[Hidden]
        public readonly ProvidesScrollMetadata $scroll,
    ) {}

    /**
     * The rows of one page, with the pages before and after it.
     *
     * @param  Paginator<int, AgentActivityRowData>  $page
     * @return self
     */
    public static function ofPage(Paginator $page): self
    {
        return new self(array_values($page->items()), ScrollMetadata::fromPaginator($page));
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
