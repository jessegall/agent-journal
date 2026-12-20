<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Words that open with the reply command: the inbox and the id of the message they answer, the answer, and the words
 * as the agent wrote them, command included.
 */
final class TaggedReplyBody extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $messageId,
        public readonly string $body,
        public readonly string $written,
    ) {}

    /**
     * The answer with the piece of text that follows it.
     */
    public function followedBy(string $piece): self
    {
        return clone ($this, [
            'body' => $this->body.$piece,
            'written' => $this->written.$piece,
        ]);
    }
}
