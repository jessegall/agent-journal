<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateUpload;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

/**
 * Moves a file given in a chat to the shared folder, where every agent finds it.
 */
final readonly class UpdateUploadCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Upload::class)]
        public string $uploadId,
    ) {}
}
