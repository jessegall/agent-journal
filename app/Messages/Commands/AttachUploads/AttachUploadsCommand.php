<?php

declare(strict_types=1);

namespace App\Messages\Commands\AttachUploads;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;

/**
 * The message carries the actor's uploads no message carries yet. Only a composing message post runs it.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class AttachUploadsCommand extends Command
{
    /**
     * @param  list<string>  $uploadIds
     */
    public function __construct(
        public string $messageId,
        public array $uploadIds,
    ) {}
}
