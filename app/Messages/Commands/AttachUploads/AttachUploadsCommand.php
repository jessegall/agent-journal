<?php

declare(strict_types=1);

namespace App\Messages\Commands\AttachUploads;

use App\Messages\MessageCommand;

/**
 * The message carries the actor's uploads no message carries yet. Only a composing message post runs it.
 *
 * @extends MessageCommand<null>
 *
 * @deprecated
 */
final readonly class AttachUploadsCommand extends MessageCommand
{
    /**
     * @param  list<string>  $uploadIds
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public array $uploadIds,
    ) {}
}
