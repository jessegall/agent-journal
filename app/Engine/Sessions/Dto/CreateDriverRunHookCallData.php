<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * What a hook call of a run reported: the id the journal gave it, its moment, its payload, the tool it is about, the id
 * the driver gave the tool call and what the journal decided.
 */
final class CreateDriverRunHookCallData extends JournalDto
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
     * @param  Option<string>  $nativeKey  the key of the native child that made the call; none for the agent itself
     */
    public function __construct(
        #[Ulid]
        public readonly string|Optional $id,
        public readonly string $event,
        #[RawData('the hook of a driver as it came in')]
        public readonly array $payload,
        public readonly Option $toolName,
        public readonly ToolType $toolType,
        public readonly Option $detail,
        public readonly Option $refusal,
        public readonly Option $driverCallId,
        public readonly HookDecision $decision,
        #[ExternalId('the driver')]
        public readonly string $turnId,
        public readonly Option $nativeKey,
    ) {}

    /**
     * The values the hook call reported that may be kept, with what the states answered it.
     *
     * @param  ObservedHookCall  $observed
     * @param  string  $turnId
     * @param  Option<string>  $nativeKey
     * @return self
     */
    public static function of(ObservedHookCall $observed, string $turnId, Option $nativeKey): self
    {
        $call = $observed->call;
        $id = $call->hookId->getOrCall(Optional::create(...));

        return new self(
            $id,
            $call->event,
            $observed->keptPayload(),
            $call->toolName,
            $call->toolType,
            $observed->keptDetail(),
            $observed->keptRefusal(),
            $call->toolUseId(),
            $observed->response->decision,
            $turnId,
            $nativeKey,
        );
    }
}
