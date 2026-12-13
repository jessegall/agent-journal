<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Attributes\Help;

/**
 * What a script reads as hook when the agent wants to stop.
 */
final class StopPayload extends JournalDto
{
    public function __construct(
        #[Help('agents.scripting.stop_values.event')]
        public readonly string $event,
        #[Help('agents.scripting.stop_values.closing_words')]
        public readonly string $closingWords,
        #[Help('agents.scripting.stop_values.is_after_refused_stop')]
        public readonly bool $isAfterRefusedStop,
    ) {}

    /**
     * The values of the hook call.
     */
    public static function fromHookCall(HookCall $call): self
    {
        $closingWords = (string) $call->closingWords();

        return new self($call->event, $closingWords, $call->isAfterRefusedStop());
    }
}
