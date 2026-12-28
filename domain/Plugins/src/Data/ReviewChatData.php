<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The chat a review was started in, with its agent.
 */
final class ReviewChatData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        #[Ulid]
        public readonly string $inboxId,
    ) {}
}
