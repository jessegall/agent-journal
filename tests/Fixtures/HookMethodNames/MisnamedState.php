<?php

declare(strict_types=1);

namespace Tests\Fixtures\HookMethodNames;

use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\SessionStarted;

/**
 * One hook method named after its input and one named otherwise; only the second is found.
 */
final class MisnamedState
{
    public function onSessionStarted(SessionStarted $input): void {}

    public function onCompaction(ContextCompacted $input): void {}
}
