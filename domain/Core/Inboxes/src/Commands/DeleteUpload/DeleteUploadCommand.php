<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteUpload;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

/**
 * Deletes a file given in a chat, with its stored copy.
 */
final readonly class DeleteUploadCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Upload::class)]
        public string $uploadId,
    ) {}
}
