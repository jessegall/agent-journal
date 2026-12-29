<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Enums\TagRefusal;

/**
 * The words of a reply command stayed in the writer's inbox, as they could not be sent where the command names.
 */
final readonly class TaggedReplyRefused implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $writerId,
        public string $namedInboxId,
        public TagRefusal $reason,
    ) {}
}
