<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Models\BookPage;

#[Handles(UpdateBookPageCommand::class)]
final readonly class UpdateBookPageHandler extends CommandHandler
{
    /**
     * Updates the page with the given changes. Who wrote them has read them.
     */
    public function handle(
        UpdateBookPageCommand $command,
        BookPage $page,
        Actor $actor,
        UpdateBookPageData $data,
    ): BookPage {
        $page->updateWith($actor, $data, $command->isNewRevision);
        $page->markReadBy($actor);

        return $page;
    }
}
