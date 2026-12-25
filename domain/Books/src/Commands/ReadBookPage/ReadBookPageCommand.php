<?php

declare(strict_types=1);

namespace Domain\Books\Commands\ReadBookPage;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\BookPageReadingData;
use Domain\Books\Data\ReadBookPageData;
use Domain\Books\Models\BookPage;

/**
 * Gives a page of a book, or the list of its revisions, and links the book to its reader.
 *
 * @extends BookCommand<BookPageReadingData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReadBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
        public ReadBookPageData $data,
    ) {}
}
