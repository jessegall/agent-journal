<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\KeepUploads;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Upload;

#[Handles(KeepUploadsCommand::class)]
final readonly class KeepUploadsHandler extends CommandHandler
{
    /**
     * Keeps the files for good.
     */
    public function handle(KeepUploadsCommand $command): void
    {
        Upload::keep($command->uploadIds);
    }
}
