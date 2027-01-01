<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateUpload;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * Stores a file in an inbox, for the message it will be given to.
 *
 * @extends MessageCommand<UploadResource>
 */
final readonly class CreateUploadCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateUploadData $data,
        public bool $expiresUnlessNamed = false,
    ) {}
}
