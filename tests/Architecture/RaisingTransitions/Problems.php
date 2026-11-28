<?php

declare(strict_types=1);

/**
 * The Problems transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'Problem::create',
    'Problem::observe',
    'Problem::beginRepair',
    'Problem::failRepair',
    'Problem::close',
    'Problem::handOff',
    'Problem::linkHandoffMessage',
    'Problem::queueOwnerRepair',
    'Problem::queueAutomaticRepair',
    'Problem::releaseQueue',
    'Problem::releaseQueueWithReason',
    'ProblemIgnore::create',
    'ProblemIgnore::accept',
    'ProblemIgnore::show',
    'ProblemAutoFix::create',
];
