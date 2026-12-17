<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * What a hook call of a run reported: the id the journal gave it, its moment, its payload, the tool it is about, the id
 * the driver gave the tool call and what the journal decided.
 */
final class CreateDriverRunHookCall extends JournalDto
{
    /**
     * @param  string|Optional  $id  the id the journal gave the call; left out for a call that has none
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $toolName
     * @param  ToolType  $toolType
     * @param  Option<string>  $detail  the few words of the tool's input that say what the call does
     * @param  Option<string>  $refusal  why the states refused the call; none when they let it through
     * @param  Option<string>  $driverCallId  the id the driver gave the tool call, to pair a request with its finish
     * @param  HookDecision  $decision
     * @param  string  $turnId  the turn of the run the call belongs to
     * @param  Option<string>  $nativeSubagentKey  the key of the native child the call reports; none for any other call
     */
    public function __construct(
        #[Ulid]
        public readonly string|Optional $id,
        public readonly string $event,
        public readonly array $payload,
        public readonly Option $toolName,
        public readonly ToolType $toolType,
        public readonly Option $detail,
        public readonly Option $refusal,
        public readonly Option $driverCallId,
        public readonly HookDecision $decision,
        public readonly string $turnId,
        public readonly Option $nativeSubagentKey,
    ) {}

    /**
     * The values the hook call reported, with what the states answered it.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @param  string  $turnId
     * @param  Option<string>  $nativeSubagentKey
     * @return self
     */
    public static function of(HookCall $call, HookResponse $response, string $turnId, Option $nativeSubagentKey): self
    {
        $id = $call->hookId->getOrCall(Optional::create(...));

        return new self(
            $id,
            $call->event,
            $call->payload,
            Option::fromValue($call->toolName, ''),
            $call->toolType,
            $call->toolSummary,
            $response->refusal(),
            $call->toolUseId(),
            $response->decision,
            $turnId,
            $nativeSubagentKey,
        );
    }
}
