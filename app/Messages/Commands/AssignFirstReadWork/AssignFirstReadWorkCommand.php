<?php

declare(strict_types=1);

namespace App\Messages\Commands\AssignFirstReadWork;

use App\Messages\MessageCommand;

/**
 * Gives the reader of a message it read for the first time the work its profile takes: none to observe, or a part
 * beside the other readers; only a read runs it.
 *
 * @extends MessageCommand<null>
 */
final readonly class AssignFirstReadWorkCommand extends MessageCommand
{
    public function __construct(public string $messageId) {}
}
