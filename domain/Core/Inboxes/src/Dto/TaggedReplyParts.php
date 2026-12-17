<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * An agent's final words split at each reply command that opens a line: the words before the first one, and each answer
 * with the message it names.
 */
final class TaggedReplyParts extends JournalDto
{
    /**
     * @param  string  $lead
     * @param  list<TaggedReplyWords>  $replies
     */
    public function __construct(
        public readonly string $lead,
        public readonly array $replies,
    ) {}
}
