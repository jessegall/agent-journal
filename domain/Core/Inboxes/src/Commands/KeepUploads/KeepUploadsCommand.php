<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\KeepUploads;

use Domain\Core\Inboxes\Commands\MessageCommand;

/**
 * Keeps files for good, as another record names them.
 *
 * @extends MessageCommand<void>
 */
final readonly class KeepUploadsCommand extends MessageCommand
{
    /**
     * @param  list<string>  $uploadIds
     */
    public function __construct(public array $uploadIds) {}
}
