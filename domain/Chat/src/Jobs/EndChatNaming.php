<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Chat\Support\FirstWordsName;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives a chat that still waits for its name the first words of its first message.
 */
final class EndChatNaming implements Job, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly int $labelRevision,
    ) {}

    /**
     * Names the chat, unless it has a name by now.
     */
    public function handle(FirstWordsName $firstWords): void
    {
        $firstWords->give($this->inboxId, $this->messageId, $this->labelRevision);
    }
}
