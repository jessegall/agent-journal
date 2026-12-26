<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * An agent's final words split at each reply command that opens a line: the words before the first one, and each answer
 * with the message it names.
 */
final class TaggedReplyText extends JournalDto
{
    /**
     * @param  string  $lead
     * @param  list<TaggedReplyBody>  $replies
     */
    public function __construct(
        public readonly string $lead,
        public readonly array $replies,
    ) {}

    /**
     * Whether the words hold no command at all, also none that names no message.
     */
    public function isOnly(string $words): bool
    {
        return $this->replies === [] && $this->lead === $words;
    }

    /**
     * The same words with what answers the message joined to the words before the first command, as those answer it too;
     * unchanged when nothing stands before a command.
     */
    public function inOneReplyTo(string $messageId): self
    {
        if (Option::fromValue(trim($this->lead))->isEmpty()) {
            return $this;
        }

        [$replies, $others] = new Collection($this->replies)
            ->partition(static fn (TaggedReplyBody $reply): bool => $reply->messageId === $messageId);

        return new self(implode([$this->lead, ...$replies->pluck('body')]), $others->values()->all());
    }
}
