<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Carbon\CarbonImmutable;

final readonly class TimedAction
{
    public function __construct(public Action $action, public int $seconds) {}

    public function waitFor(RequestDescription $action): WaitDefinition
    {
        $type = new RoutineType('timed-action', 1);
        $input = ['action' => $action->fields(), 'seconds' => $this->seconds];
        $description = new RequestDescription($type, $input);
        $deadline = CarbonImmutable::now()->addSeconds($this->seconds);

        return new WaitDefinition($description, $deadline, null);
    }
}
