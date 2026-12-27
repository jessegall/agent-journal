<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteUpload;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

/**
 * Deletes a file given in an inbox, with its stored copy.
 *
 * @extends MessageCommand<null>
 */
#[Policy(Inbox::class, Authorize::Use)]
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeleteUploadCommand extends MessageCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Upload::class)]
        public string $uploadId,
    ) {}
}
