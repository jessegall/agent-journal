<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateUpload;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * Moves a file given in an inbox to the shared folder, where every agent finds it.
 *
 * @extends MessageCommand<UploadResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
final readonly class UpdateUploadCommand extends MessageCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Upload::class)]
        public string $uploadId,
    ) {}
}
