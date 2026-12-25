<?php

declare(strict_types=1);

namespace Domain\Books\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a reader of a page of a book saw of it last, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class BookPageReadingResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pageId
     * @param  string  $actorId
     * @param  Option<string>  $body
     * @param  int  $textVersion
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<BookPageResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pageId,
        public readonly string $actorId,
        public readonly Option $body,
        public readonly int $textVersion,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(BookPage::class)]
        public readonly Option $root,
    ) {}
}
