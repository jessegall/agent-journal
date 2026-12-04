<?php

declare(strict_types=1);

/**
 * The Setups transitions that raise facts, each called only inside a unit: a command handler, a required listener or
 * a model (ModelRaiseCallerTest).
 */
return [
    'SetupRun::create',
    'SetupRun::open',
    'SetupRun::enter',
    'SetupRun::dismiss',
    'SetupRun::restart',
    'SetupRun::complete',
];
