<?php

declare(strict_types=1);

use App\Accounts\Enums\SignInStatus;
use App\Events\Accounts\AccountAdded;
use App\Events\Accounts\AccountRemoved;
use App\Events\Accounts\AccountRenamed;
use App\Events\Accounts\AccountsChanged;
use App\Events\Accounts\AccountSignedIn;
use App\Events\Accounts\AccountStartDefaultsChanged;
use App\Events\Accounts\ProfileRetired;
use App\Events\Accounts\ProfileRevisionRevoked;
use App\Events\Accounts\ProfileRunFinished;
use App\Events\Accounts\ProfileRunStarted;
use App\Events\Accounts\ProfileRunSuspended;
use App\Events\Accounts\SignInAttemptChanged;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Enums\ProfileRunStatus;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Profiles with their role, owning transition or sending files; EventProducerTest fails on a producer not
 * listed.
 */
return [
    AccountAdded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountAdded('account', 'claude'),
    ],
    AccountRenamed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::rename',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountRenamed('claude-code', 'account'),
    ],
    AccountsChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Listeners/NotifyAccountsPage.php',
        ],
    ],
    AccountSignedIn::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::signInAgain',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountSignedIn('account', 'claude'),
    ],
    AccountStartDefaultsChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::setStartDefaults',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountStartDefaultsChanged('account', 'claude'),
    ],
    SignInAttemptChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => [
            'SignInAttempt::create',
            'SignInAttempt::runIn',
            'SignInAttempt::showChallenge',
            'SignInAttempt::takeAnswer',
            'SignInAttempt::complete',
            'SignInAttempt::end',
        ],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SignInAttemptChanged('attempt', 'claude', SignInStatus::Waiting),
    ],
    ProfileRevisionRevoked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRevisionRetirement::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRevisionRevoked(ProfileKey::fromString('agent'), 1, 'revision'),
    ],
    AccountRemoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::remove',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountRemoved('claude-code', 'account'),
    ],
    ProfileRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Profile::retire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRetired('profile'),
    ],
    ProfileRunStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRun::startOn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRunStarted('run', 1),
    ],
    ProfileRunSuspended::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRun::suspendOn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRunSuspended('run', 1),
    ],
    ProfileRunFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRun::finish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRunFinished('run', ProfileRunStatus::cases()[0]),
    ],
];
