<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateUpload;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Models\Inbox;

/**
 * Stores a file in an inbox, for the message it will be given to.
 */
final readonly class CreateUploadCommand extends MessageCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateUploadData $data,
    ) {}
}
