<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The receipt of a subagent's work as it is sent out: the pair, the subject and the conversation, never its digests.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentAssignmentResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $parentActorId,
        public readonly string $childActorId,
        public readonly string $subject,
        public readonly string $inboxId,
        public readonly string $messageId,
    ) {}
}
