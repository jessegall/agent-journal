<?php

declare(strict_types=1);

namespace App\Deprecated\States\Inspection\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Models\HookCall;
use App\Deprecated\Sharing\Concerns\OptionalOrMissing;
use App\Deprecated\Support\Storage\Data\WalkStep;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * @method static static from(HookCall $call)
 *
 * The last answered call of a stack: its exact reply and only the states its walk asked, top first.
 *
 * @deprecated
 */
final class InspectedCall extends Data
{
    use OptionalOrMissing;

    /**
     * @param  list<WalkStep>  $steps
     */
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $hookId,
        public readonly ReplyType $reply,
        public readonly string $stdout,
        #[DataCollectionOf(WalkStep::class)]
        public readonly array $steps,
    ) {}

    public static function fromHookCall(HookCall $call): self
    {
        return new self($call->event_id, $call->answer->type, $call->answer->stdout, $call->steps->steps);
    }
}
