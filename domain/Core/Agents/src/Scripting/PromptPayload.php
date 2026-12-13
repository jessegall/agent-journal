<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Attributes\Help;

/**
 * What a script reads as hook when a prompt is submitted.
 */
final class PromptPayload extends JournalDto
{
    public function __construct(
        #[Help('agents.scripting.prompt_values.event')]
        public readonly string $event,
        #[Help('agents.scripting.prompt_values.prompt')]
        public readonly string $prompt,
    ) {}

    /**
     * The values of the hook call.
     */
    public static function fromHookCall(HookCall $call): self
    {
        $prompt = (string) $call->promptText();

        return new self($call->event, $prompt);
    }
}
