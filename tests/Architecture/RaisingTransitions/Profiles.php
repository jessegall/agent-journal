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
    'SignInAttempt::takeReply',
    'SignInAttempt::complete',
    'SignInAttempt::end',
    'Profile::retire',
    'ProfileDraft::edit',
    'ProfileDraft::keepRevision',
    'ScriptTestRun::create',
    'ScriptTestRun::advance',
    'ScriptTestRun::cancel',
    'ProfileRun::startOn',
    'ProfileRun::suspendOn',
    'ProfileRun::finish',
];
