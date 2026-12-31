<?php

declare(strict_types=1);

namespace Domain\Code\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A person chose the chat of the editor of a project.
 */
final readonly class CodeChatChosen implements BusMessage
{
    public function __construct(
        public string $projectId,
        public string $actorId,
    ) {}
}
