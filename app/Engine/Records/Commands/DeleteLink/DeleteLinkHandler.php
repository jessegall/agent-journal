<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\DeleteLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\Link;

#[Handles(DeleteLinkCommand::class)]
final readonly class DeleteLinkHandler extends CommandHandler
{
    /**
     * Deletes the link.
     */
    public function handle(Link $link): void
    {
        $link->delete();
    }
}
