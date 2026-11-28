<?php

declare(strict_types=1);

namespace App\Stacks\StartPayloads;

use App\Models\Drivers\DriverRequest;
use App\Stacks\Contracts\StartPayload;
use App\Values\StackTarget;

/**
 * A change of a driver setting a session asked for: the request that carries it and the session's stack.
 */
final readonly class DriverSettingStart implements StartPayload
{
    public function __construct(public DriverRequest $request, public StackTarget $target) {}
}
