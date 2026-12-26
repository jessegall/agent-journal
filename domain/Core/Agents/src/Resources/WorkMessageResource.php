<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What an agent and its child agent wrote each other as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class WorkMessageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $agentId
     * @param  Option<string>  $messageId
     * @param  WorkMessageType  $type
     * @param  bool  $isByAssignee
     * @param  Option<string>  $title
     * @param  Option<string>  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $changedFiles
     * @param  Option<AgentResource>  $agent
     */
    public function __construct(
        public readonly string $id,
        public readonly string $agentId,
        public readonly Option $messageId,
        public readonly WorkMessageType $type,
        public readonly bool $isByAssignee,
        public readonly Option $title,
        public readonly Option $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $changedFiles,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $agent,
    ) {}
}
