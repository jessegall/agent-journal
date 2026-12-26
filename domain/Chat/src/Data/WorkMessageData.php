<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Enums\WorkMessageType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a chat shows of something its agent and a child agent wrote each other, beside the text the entry holds.
 */
#[TypeScript]
final class WorkMessageData extends JournalData
{
    /**
     * @param  string  $agentId  the child agent
     * @param  string  $name
     * @param  ChatAuthorData  $parent  the agent that started it
     * @param  Option<BadgeData>  $badge  where the child agent runs, when that is not in the journal
     * @param  WorkMessageType  $type
     * @param  bool  $isByAssignee
     * @param  Option<string>  $title  a few words for the work
     * @param  Option<DriverMarkData>  $mark  the mark of the driver of the child agent
     * @param  Option<string>  $changes  how many files it changed, for a report of one that changed any
     * @param  Option<StartedAgentStateData>  $state  how the child agent of a job was doing when the entry was read
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly string $name,
        public readonly ChatAuthorData $parent,
        public readonly Option $badge,
        public readonly WorkMessageType $type,
        public readonly bool $isByAssignee,
        public readonly Option $title,
        public readonly Option $mark,
        public readonly Option $changes,
        public readonly Option $state,
    ) {}
}
