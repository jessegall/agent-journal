<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Enums\WorkMessageType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a chat shows of something agents wrote each other, beside the text the entry holds.
 */
#[TypeScript]
final class TalkData extends JournalData
{
    /**
     * @param  Option<string>  $agentId  the child agent; none between agents that are not each other's child
     * @param  string  $name  the other one: the child agent, or who wrote or reads it
     * @param  ChatAuthorData  $agent  the agent of the chat
     * @param  list<ChatAuthorData>  $readers  who it is for
     * @param  string  $between  the actors it is between, the same whichever of them wrote
     * @param  Option<BadgeData>  $badge  where the child agent runs, when that is not in the journal
     * @param  WorkMessageType  $type
     * @param  bool  $isByAssignee  whether it came to the agent of the chat
     * @param  Option<string>  $title  a few words for the work
     * @param  Option<DriverMarkData>  $mark  the mark of the driver of the child agent
     * @param  Option<string>  $changes  how many files it changed, for a report of one that changed any
     * @param  Option<StartedAgentStateData>  $state  how the child agent of a job was doing when the entry was read
     */
    public function __construct(
        public readonly Option $agentId,
        public readonly string $name,
        public readonly ChatAuthorData $agent,
        #[DataCollectionOf(ChatAuthorData::class)]
        public readonly array $readers,
        public readonly string $between,
        public readonly Option $badge,
        public readonly WorkMessageType $type,
        public readonly bool $isByAssignee,
        public readonly Option $title,
        public readonly Option $mark,
        public readonly Option $changes,
        public readonly Option $state,
    ) {}

    /**
     * The name of what these actors write each other, the same in any order.
     *
     * @param  list<string>  $actorIds
     * @return string
     */
    public static function betweenOf(array $actorIds): string
    {
        sort($actorIds);

        return implode(' ', $actorIds);
    }
}
