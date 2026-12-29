<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The turn of the agent of a chat: whether the agent works on one, whether it thinks between two tools, and the way to
 * stop it.
 */
#[TypeScript]
final class ChatAgentTurnData extends JournalData
{
    /**
     * @param  bool  $isWorking  whether a turn runs whose start is over
     * @param  bool  $isThinking  whether that turn uses no tool now, as far as its driver reports
     * @param  Option<ChatStopData>  $stop  the way to stop the turn, also while it starts; none while no turn runs
     * @param  Option<ChatRunMomentData>  $moment  how far the chat's runs were; none for a chat without one
     */
    public function __construct(
        public readonly bool $isWorking,
        public readonly bool $isThinking,
        public readonly Option $stop,
        #[WithCastAndTransformer(OptionCast::class, ChatRunMomentData::class)]
        public readonly Option $moment = new None(),
    ) {}

    /**
     * The turn of an agent that rests.
     *
     * @param  Option<ChatRunMomentData>  $moment
     * @return self
     */
    public static function none(Option $moment = new None()): self
    {
        return new self(isWorking: false, isThinking: false, stop: new None(), moment: $moment);
    }

    /**
     * Whether no turn runs any more, not even one that still starts.
     */
    public function isOver(): bool
    {
        return $this->stop->isEmpty();
    }

    /**
     * The turn without what changes at each tool, for whoever is not told of those.
     */
    public function withoutTools(): self
    {
        return new self($this->isWorking, isThinking: false, stop: $this->stop, moment: $this->moment);
    }
}
