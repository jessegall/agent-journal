<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Enums\LinkChangeType;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What changed about a message here, and which version of its words that made or is about.
 */
final class NewLinkChange extends JournalDto
{
    /**
     * @param  LinkChangeType  $type
     * @param  string  $messageId
     * @param  int  $revision
     * @param  Option<string>  $actorId  who reacted or read it; none for a change of the message itself
     * @param  Option<Reaction>  $reaction
     */
    public function __construct(
        public readonly LinkChangeType $type,
        #[Ulid]
        public readonly string $messageId,
        public readonly int $revision,
        public readonly Option $actorId = new None(),
        public readonly Option $reaction = new None(),
    ) {}
}
