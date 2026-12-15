<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use PhpOption\Option;

/**
 * What a hook call of a run reported: its moment, its payload and the tool it is about.
 */
final class CreateDriverRunHookCall extends JournalDto
{
    /**
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $toolName
     * @param  ToolType  $toolType
     * @param  Option<string>  $detail  the few words of the tool's input that say what the call does
     * @param  Option<string>  $refusal  why the states refused the call; none when they let it through
     */
    public function __construct(
        public readonly string $event,
        public readonly array $payload,
        public readonly Option $toolName,
        public readonly ToolType $toolType,
        public readonly Option $detail,
        public readonly Option $refusal,
    ) {}

    /**
     * The values the hook call reported, with what the states answered it.
     */
    public static function of(HookCall $call, HookResponse $response): self
    {
        $toolName = Option::fromValue($call->toolName, '');

        $refusal = $response->refusal();

        return new self(
            $call->event,
            $call->payload,
            $toolName,
            $call->toolType,
            $call->toolSummary,
            $refusal,
        );
    }
}
