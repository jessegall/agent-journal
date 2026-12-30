<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Options\None;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * An agent's words split at each reply command that opens a line: the words before the first one, each block with where
 * it goes, and the words after blocks that a line ended.
 */
final class TaggedReplyText extends JournalDto
{
    /**
     * @param  string  $lead
     * @param  list<TaggedReplyBody>  $replies
     * @param  Option<string>  $after
     */
    public function __construct(
        public readonly string $lead,
        public readonly array $replies,
        public readonly Option $after = new None(),
    ) {}

    /**
     * Whether the words hold no command at all, also none that names no message.
     */
    public function isOnly(string $words): bool
    {
        return $this->replies === [] && $this->lead === $words;
    }

    /**
     * Whether no words stand outside the blocks.
     */
    public function isTaggedWhole(): bool
    {
        return Option::fromValue(trim(implode([$this->lead, ...$this->after])))->isEmpty();
    }

    /**
     * The words that stay where they were written: those outside the blocks, with those of the blocks given here.
     *
     * @param  list<TaggedReplyBody>  $staying
     * @return string
     */
    public function restWith(array $staying): string
    {
        $rest = implode([$this->lead, ...array_column($staying, 'body')]);

        if ($this->after->isEmpty() || Option::fromValue($rest)->isEmpty()) {
            return implode([$rest, ...$this->after]);
        }

        return implode("\n\n", [rtrim($rest), ...$this->after]);
    }

    /**
     * The same words with what answers the message joined to those outside the blocks, as they answer it too; unchanged
     * when nothing stands outside the blocks.
     */
    public function inOneReplyTo(string $messageId): self
    {
        if ($this->isTaggedWhole()) {
            return $this;
        }

        [$replies, $others] = new Collection($this->replies)
            ->partition(static fn (TaggedReplyBody $reply): bool => $reply->answers($messageId));

        return new self($this->restWith($replies->values()->all()), $others->values()->all());
    }
}
