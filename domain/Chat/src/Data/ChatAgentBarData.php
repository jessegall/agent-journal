<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar under a chat's composer: what the agent is doing now, or that it is idle, and the agent its menu opens.
 */
#[TypeScript]
final class ChatAgentBarData extends JournalData
{
    /**
     * @param  bool  $isWorking
     * @param  string  $restingLabel
     * @param  Option<ChatAgentData>  $agent  the chat's agent; none for a chat without one
     * @param  string  $menuLabel
     * @param  string  $openAgentLabel
     * @param  string  $workingLabel
     * @param  string  $thinkingLabel
     * @param  Option<ChatStopData>  $stop  the way to stop the agent; none while it is idle
     * @param  string  $waitingLabel
     * @param  Option<string>  $waitingFor  what the agent says it waits for; none while it waits for nothing
     * @param  string  $stoppingLabel
     * @param  bool  $isOffline
     */
    public function __construct(
        public readonly bool $isWorking,
        public readonly string $restingLabel,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $agent,
        public readonly string $menuLabel,
        public readonly string $openAgentLabel,
        public readonly string $workingLabel,
        public readonly string $thinkingLabel,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $stop,
        public readonly string $waitingLabel,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $waitingFor,
        public readonly string $stoppingLabel,
        public readonly bool $isOffline,
    ) {}
}
