<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PrepareUploadFolders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\UploadFolderData;

/**
 * Makes the folders the member's files lie in, and gives them: the shared one, and that of each of its inboxes with a file.
 *
 * @extends InboxCommand<list<UploadFolderData>>
 */
final readonly class PrepareUploadFoldersCommand extends InboxCommand implements InternalCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $memberId,
    ) {}
}
