<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The answer to a question stands in no chat, so its agent is told.
 */
final readonly class AnswerUnwritten implements BusMessage
{
    /**
     * @param  string  $actorId  the agent it is for
     * @param  string  $source  what it is about; a newer one of it replaces one not read yet
     * @param  string  $line
     * @param  string  $writerId  who answered
     */
    public function __construct(
        public string $actorId,
        public string $source,
        public string $line,
        public string $writerId,
    ) {}
}
