<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The receipt of a child agent's work as it is sent out: the pair, the subject and the conversation, never its digests.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentAssignmentResource extends JournalResource implements AgentAssignmentContract
{
    /**
     * @param  string  $id
     * @param  string  $parentId
     * @param  string  $parentActorId
     * @param  string  $childId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  Option<string>  $receivedMessageId
     * @param  Option<string>  $originId
     * @param  Option<string>  $resultId
     * @param  Option<string>  $stoppedRunId
     * @param  string  $subject
     * @param  string  $requestDigest
     * @param  string  $inputDigest
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<int>  $receivedMessageNumber
     * @param  Option<int>  $receivedMessageVersion
     * @param  Option<string>  $provider
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $workspaceMode
     * @param  Option<string>  $placement
     * @param  Option<string>  $originType
     * @param  Option<int>  $originHolderRevision
     * @param  Option<string>  $resultType
     * @param  Option<AgentResource>  $child
     * @param  Option<AgentResource>  $parent
     */
    public function __construct(
        public readonly string $id,
        public readonly string $parentId,
        public readonly string $parentActorId,
        public readonly string $childId,
        public readonly string $childActorId,
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly Option $receivedMessageId,
        public readonly Option $originId,
        public readonly Option $resultId,
        public readonly Option $stoppedRunId,
        public readonly string $subject,
        public readonly string $requestDigest,
        public readonly string $inputDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $receivedMessageNumber,
        public readonly Option $receivedMessageVersion,
        public readonly Option $provider,
        public readonly Option $model,
        public readonly Option $effort,
        public readonly Option $workspaceMode,
        public readonly Option $placement,
        public readonly Option $originType,
        public readonly Option $originHolderRevision,
        public readonly Option $resultType,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $child,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $parent,
    ) {}
}
