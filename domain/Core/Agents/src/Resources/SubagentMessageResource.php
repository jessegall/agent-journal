<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What an agent and its subagent wrote each other as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SubagentMessageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $agentId
     * @param  Option<string>  $messageId
     * @param  SubagentMessageType  $type
     * @param  bool  $isBySubagent
     * @param  int  $changedFiles
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $title
     * @param  Option<string>  $body
     * @param  Option<AgentResource>  $agent
     */
    public function __construct(
        public readonly string $id,
        public readonly string $agentId,
        public readonly Option $messageId,
        public readonly SubagentMessageType $type,
        public readonly bool $isBySubagent,
        public readonly int $changedFiles,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $title,
        public readonly Option $body,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $agent,
    ) {}
}
