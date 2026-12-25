<?php

declare(strict_types=1);

namespace Domain\Books\Commands\RestoreBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\BookPage;
use Domain\Books\Models\BookPageRevision;
use Domain\Books\Resources\BookPageResource;

/**
 * Gives a page of a book the text of one of its earlier revisions again.
 *
 * @extends BookCommand<BookPageResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(BookPage::class, Authorize::Update)]
final readonly class RestoreBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
        #[Child(BookPageRevision::class)]
        public string $revisionId,
    ) {}
}
