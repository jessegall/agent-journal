<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use Domain\Scripts\Attributes\Help;

/**
 * What a script reads as hook when a tool is requested or finishes.
 */
final class ToolPayload extends JournalDto
{
    public function __construct(
        #[Help('scripts.values.tool_values.event')]
        public readonly string $event,
        #[Help('scripts.values.tool_values.tool')]
        public readonly string $tool,
        #[Help('scripts.values.tool_values.command')]
        public readonly string $command,
    ) {}

    /**
     * The values of the hook call, which a tool hook makes with the tool it names.
     */
    public static function fromHookCall(HookCall $call): self
    {
        $command = (string) $call->shellCommand()->getOrElse(null);

        return new self($call->event, $call->toolName->get(), $command);
    }
}
