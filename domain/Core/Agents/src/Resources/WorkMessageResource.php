<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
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
     * @param  Option<bool>  $requestsAnswer
     * @param  Option<AgentResource>  $agent
     * @param  Option<string>  $repliesToMessageId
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
        public readonly Option $requestsAnswer,
        #[RelatedResourceOf(Agent::class)]
        public readonly Option $agent,
        public readonly Option $repliesToMessageId,
    ) {}

    /**
     * Whether the message asked for an answer; refused unless the filters read it.
     */
    public function requestsAnswer(): bool
    {
        return $this->requestsAnswer->getOrThrow(RelationNotSelected::named('requestsAnswer'));
    }

    /**
     * The id of the message this one replies to, none when it replies to none; refused unless the filters read it.
     *
     * @return Option<string>
     */
    public function repliesToMessageId(): Option
    {
        $this->requestsAnswer();

        return $this->repliesToMessageId;
    }
}
