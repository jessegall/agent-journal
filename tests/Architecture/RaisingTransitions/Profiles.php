<?php

declare(strict_types=1);

/**
 * The Profiles transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'Account::rename',
    'Account::signInAgain',
    'Account::setStartDefaults',
    'SignInAttempt::runIn',
    'SignInAttempt::showChallenge',
    'SignInAttempt::takeAnswer',
    'SignInAttempt::complete',
    'SignInAttempt::end',
    'Profile::retire',
    'ProfileRun::startOn',
    'ProfileRun::suspendOn',
    'ProfileRun::finish',
];
