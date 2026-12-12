<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateUpload;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Stores a file in an inbox, for the message it will be given to.
 */
final readonly class CreateUploadCommand extends MessageCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateUploadData $data,
    ) {}
}
