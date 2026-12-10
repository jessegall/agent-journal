<?php

declare(strict_types=1);

namespace App\States\Inspection\Data;

use App\Data\Attributes\Rules\ExternalId;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Models\HookCall;
use App\Sharing\Concerns\OptionalOrMissing;
use App\Support\Storage\Data\WalkStep;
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
