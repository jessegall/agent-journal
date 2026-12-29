<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Chat\Enums\ChatTabStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a chat stands in its tab, the same for everyone who has it open.
 */
#[TypeScript]
final class ChatTabStandingData extends JournalData
{
    /**
     * @param  bool  $isWaiting  whether a card docked in the chat waits for the viewer
     * @param  Option<ChatTabStatus>  $displayStatus  how it stands; none without an agent or a waiting card
     * @param  Option<ChatAgentMarkData>  $agent  the chat's agent; none for a chat without one
     */
    public function __construct(
        public readonly bool $isWaiting,
        public readonly Option $displayStatus,
        public readonly Option $agent,
    ) {}
}
