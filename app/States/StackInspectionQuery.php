<?php

declare(strict_types=1);

namespace App\States;

use App\Drivers\Models\HookCall;
use App\Resolvers\Agents\AuthorizedStackResolver;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Contracts\StackInspectionQuery as StackInspectionQueryContract;
use App\States\Data\StackTarget;
use App\States\Inspection\Data\InspectedCall;
use App\States\Inspection\Data\StackInspection;

/**
 * The named read a signed-in user makes of any agent's stack: an explicit authorized query, never the calling agent's
 * own scope.
 */
final readonly class StackInspectionQuery implements StackInspectionQueryContract
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private StackRestorer $restorer,

    ) {}

    public function forTarget(StackTarget $target): StackInspection
    {
        $description = $target->description();
        $missing = StackMissing::forTarget($description);
        $record = AuthorizedStackResolver::forTarget($target)->resolve()->getOrThrow($missing);
        $lastCall = $record->links()->among(HookCall::query()->authorizedFor($target))->latest('id')->first();
        $stack = $this->restorer->restore($record->frames, $record->target);

        return StackInspection::of($record, $stack, InspectedCall::optionalOrMissing($lastCall));
    }
}
