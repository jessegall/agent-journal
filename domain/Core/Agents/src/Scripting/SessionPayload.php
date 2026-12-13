<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Attributes\Help;

/**
 * What a script reads as hook when a session starts or ends.
 */
final class SessionPayload extends JournalDto
{
    public function __construct(
        #[Help('agents.scripting.session_values.event')]
        public readonly string $event,
    ) {}

    /**
     * The values of the hook call.
     */
    public static function fromHookCall(HookCall $call): self
    {
        return new self($call->event);
    }
}
