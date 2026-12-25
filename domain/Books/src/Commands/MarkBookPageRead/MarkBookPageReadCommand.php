<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MarkBookPageRead;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\BookPage;

/**
 * Keeps that the actor read a page of a book as it is now, so only what comes later is new to them.
 *
 * @extends BookCommand<null>
 */
#[PageCommand]
#[Policy(BookPage::class, Authorize::Read)]
final readonly class MarkBookPageReadCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(BookPage::class)]
        public string $pageId,
    ) {}
}
