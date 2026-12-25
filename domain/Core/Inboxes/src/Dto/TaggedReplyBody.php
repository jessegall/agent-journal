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

    /**
     * Whether the other words answer the same message.
     */
    public function answersWith(self $other): bool
    {
        return $this->inboxId === $other->inboxId && $this->messageId === $other->messageId;
    }

    /**
     * The answer with another one to the same message below it.
     */
    public function above(self $other): self
    {
        return clone ($this, [
            'body' => rtrim($this->body)."\n\n".ltrim($other->body),
            'written' => $this->written.$other->written,
        ]);
    }
}
