<?php

declare(strict_types=1);

/**
 * The Profiles transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'Account::rename',
    'Profile::retire',
    'ProfileRun::startOn',
    'ProfileRun::suspendOn',
    'ProfileRun::resumeAfter',
    'ProfileRun::finish',
];
