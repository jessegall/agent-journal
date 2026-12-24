<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Chat\Data\Builders\ChatAgentBarDataBuilder;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The status at the bottom of a chat's message box: what the agent is doing now, or that it is idle, and which agent it
 * is.
 */
#[Buildable]
#[TypeScript]
final class ChatAgentBarData extends JournalData
{
    use ChatAgentBarDataBuilder;

    /**
     * @param  string  $restingLabel
     * @param  Option<ChatAgentData>  $agent  the chat's agent; none for a chat without one
     * @param  string  $workingLabel
     * @param  string  $thinkingLabel
     * @param  Option<ChatStopData>  $stop  the way to stop the agent, which also says that it works; none while it is idle
     * @param  string  $waitingLabel
     * @param  Option<string>  $waitingFor  what the agent says it waits for; none while it waits for nothing
     * @param  string  $stoppingLabel
     * @param  bool  $isOffline
     * @param  Option<string>  $startLine  what the start of the agent does now; none while it does not start
     * @param  Option<ProjectLocationData>  $location  the project the agent works in; none while it works in none
     * @param  Option<string>  $branch  the Git branch the agent works on; none outside Git
     * @param  Option<AgentChangeData>  $change  the change of the agent its next turn runs on; none when it goes on as it was
     */
    public function __construct(
        public readonly string $restingLabel,
        public readonly Option $agent,
        public readonly string $workingLabel,
        public readonly string $thinkingLabel,
        public readonly Option $stop,
        public readonly string $waitingLabel,
        public readonly Option $waitingFor,
        public readonly string $stoppingLabel,
        public readonly bool $isOffline,
        public readonly Option $startLine,
        #[WithCastAndTransformer(OptionCast::class, ProjectLocationData::class)]
        public readonly Option $location,
        public readonly Option $branch,
        public readonly Option $change,
    ) {}
}
