<?php

declare(strict_types=1);

namespace App\States;

use App\Drivers\Models\HookCall;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Concerns\ResolvesTargetStacks;
use App\States\Contracts\StackInspector as StackInspectorContract;
use App\States\Data\StackTarget;
use App\States\Inspection\Data\InspectedCall;
use App\States\Inspection\Data\StackInspection;

/**
 * The named read a signed-in user makes of any agent's stack: an explicit authorized query, never the calling agent's
 * own scope.
 *
 * @deprecated
 */
final readonly class StackInspector implements StackInspectorContract
{
    use ResolvesTargetStacks;

    public function __construct(
        private StackRestorer $restorer,
    ) {}

    public function forTarget(StackTarget $target): StackInspection
    {
        $description = $target->description();
        $missing = StackMissing::forTarget($description);
        $record = $this->authorizedStackOf($target)->getOrThrow($missing);
        $lastCall = $record->links()->among(HookCall::query()->authorizedFor($target))->latest('id')->first();
        $stack = $this->restorer->restore($record->frames, $record->target);

        return StackInspection::of($record, $stack, InspectedCall::optionalOrMissing($lastCall));
    }
}
