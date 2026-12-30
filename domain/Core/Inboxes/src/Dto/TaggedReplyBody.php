<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Replies\ImportantTag;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Words that open with the reply command: the inbox they go to, the message they answer there, which is none for words
 * that answer none, and the words.
 */
final class TaggedReplyBody extends JournalDto
{
    /**
     * @param  string  $inboxId
     * @param  Option<string>  $messageId
     * @param  string  $body
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly Option $messageId,
        public readonly string $body,
    ) {}

    /**
     * The answer with the piece of text that follows it.
     */
    public function followedBy(string $piece): self
    {
        return clone ($this, ['body' => $this->body.$piece]);
    }

    /**
     * The answer with the tag that calls it important.
     */
    public function calledImportant(): self
    {
        return clone ($this, ['body' => ImportantTag::LINE."\n".$this->body]);
    }

    /**
     * The words of a block that a line ended, without the line break before that line.
     */
    public function ended(): self
    {
        return clone ($this, ['body' => rtrim($this->body, "\n")]);
    }

    /**
     * Whether the words answer the message.
     */
    public function answers(string $messageId): bool
    {
        return $this->messageId->select($messageId)->isDefined();
    }

    /**
     * Whether the other words go to the same place.
     */
    public function answersWith(self $other): bool
    {
        return $this->inboxId === $other->inboxId
            && $this->messageId->isSameAs($other->messageId);
    }

    /**
     * The answer with another one to the same message below it.
     */
    public function above(self $other): self
    {
        return clone ($this, ['body' => rtrim($this->body)."\n\n".ltrim($other->body)]);
    }
}
