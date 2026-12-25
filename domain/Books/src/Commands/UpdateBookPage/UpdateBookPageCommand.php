<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Models\BookPage;
use Domain\Books\Resources\BookPageResource;

/**
 * Changes one page of a book.
 *
 * @extends BookCommand<BookPageResource>
 */
#[PageCommand]
#[Policy(BookPage::class, Authorize::Update)]
final readonly class UpdateBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $pageId
     * @param  UpdateBookPageData  $data
     * @param  bool  $isNewRevision  whether the text is a revision of its own, also while the actor goes on writing
     */
    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
        public UpdateBookPageData $data,
        public bool $isNewRevision = false,
    ) {}
}
