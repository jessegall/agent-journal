<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookPage;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\BookPage;

/**
 * Deletes a page of a book.
 *
 * @extends BookCommand<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class DeleteBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
    ) {}
}
