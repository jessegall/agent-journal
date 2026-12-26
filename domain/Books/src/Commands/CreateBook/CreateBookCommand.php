<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBook;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Resources\BookResource;

/**
 * Creates a book with the next book number and its first chapters.
 *
 * @extends BookCommand<BookResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateBookCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateBookData $data,
    ) {}
}
