<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\Builders\ChatAgentBarDataBuilder;
use Domain\Core\Agents\Data\AgentWaitData;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The status at the bottom of a chat's message box: the words for what the agent does, what it starts with or waits for,
 * and which agent it is.
 */
#[Buildable]
#[TypeScript]
final class ChatAgentBarData extends JournalData
{
    use ChatAgentBarDataBuilder;

    /**
     * @param  string  $restingLabel
     * @param  Option<string>  $agentActorId  the chat's agent; none for a chat without one
     * @param  string  $workingLabel
     * @param  string  $thinkingLabel
     * @param  string  $waitingLabel
     * @param  Option<string>  $waitingFor  what the agent says it waits for; none while it waits for nothing
     * @param  string  $stoppingLabel
     * @param  bool  $isOffline
     * @param  bool  $isStarting  whether the agent starts and does not read its message yet
     * @param  Option<string>  $startLine  what that start does now; none when it is no more than starting
     * @param  Option<ProjectLocationData>  $location  the project the agent works in; none while it works in none
     * @param  Option<string>  $branch  the Git branch the agent works on; none outside Git
     * @param  Option<AgentChangeData>  $change  the change of the agent its next turn runs on; none when it goes on as it was
     * @param  Option<ChatRunMomentData>  $moment  how far the chat's runs were; none for a chat without one
     * @param  Option<AgentWaitData>  $startWait  what that start waits for, and what happens next; none while it goes on
     */
    public function __construct(
        public readonly string $restingLabel,
        public readonly Option $agentActorId,
        public readonly string $workingLabel,
        public readonly string $thinkingLabel,
        public readonly string $waitingLabel,
        public readonly Option $waitingFor,
        public readonly string $stoppingLabel,
        public readonly bool $isOffline,
        public readonly bool $isStarting,
        public readonly Option $startLine,
        #[WithCastAndTransformer(OptionCast::class, ProjectLocationData::class)]
        public readonly Option $location,
        public readonly Option $branch,
        public readonly Option $change,
        #[WithCastAndTransformer(OptionCast::class, ChatRunMomentData::class)]
        public readonly Option $moment = new None(),
        #[WithCastAndTransformer(OptionCast::class, AgentWaitData::class)]
        public readonly Option $startWait = new None(),
    ) {}
}
