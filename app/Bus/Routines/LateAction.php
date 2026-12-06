<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;

final readonly class LateAction
{
    public function __construct(
        public RoutineRun $run,
        public RoutineEntry $entry,
        public RoutineAttempt $attempt,
        public ActionDefinition $definition,
        public Action $action,
        public ActionIdentity $identity,
    ) {}
}
