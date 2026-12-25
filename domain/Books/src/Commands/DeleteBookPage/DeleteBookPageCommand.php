<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\BookPage;

/**
 * Deletes a page of a book.
 *
 * @extends BookCommand<null>
 */
#[PageCommand]
#[Policy(BookPage::class, Authorize::Delete)]
final readonly class DeleteBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
    ) {}
}
