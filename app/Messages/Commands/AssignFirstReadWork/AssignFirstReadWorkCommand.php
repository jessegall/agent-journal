<?php

declare(strict_types=1);

namespace App\Messages\Commands\AssignFirstReadWork;

use App\Bus\Command;

/**
 * Gives the reader of a message it read for the first time the work its profile takes: none to observe, the message
 * claimed for itself, or a part beside the other readers; only a read runs it.
 *
 * @extends Command<null>
 */
final readonly class AssignFirstReadWorkCommand extends Command
{
    public function __construct(public string $messageId) {}
}
