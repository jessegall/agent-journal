<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The receipt of a subagent's work as it is sent out: the pair, the subject and the conversation, never its digests.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentAssignmentResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $parentId
     * @param  string  $parentActorId
     * @param  string  $childId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $subject
     * @param  string  $requestDigest
     * @param  string  $inputDigest
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<AgentResource>  $child
     * @param  Option<ActorResource>  $childActor
     * @param  Option<InboxResource>  $inbox
     * @param  Option<MessageResource>  $message
     * @param  Option<AgentResource>  $parent
     * @param  Option<ActorResource>  $parentActor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $parentId,
        public readonly string $parentActorId,
        public readonly string $childId,
        public readonly string $childActorId,
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly string $subject,
        public readonly string $requestDigest,
        public readonly string $inputDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $child,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $childActor,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $message,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $parent,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $parentActor,
    ) {}
}
