<?php

declare(strict_types=1);

use App\Events\Accounts\AccountRemoved;
use App\Events\Accounts\AccountRenamed;
use App\Events\Accounts\ProfileRetired;
use App\Events\Accounts\ProfileRevisionRevoked;
use App\Events\Accounts\ProfileRunFinished;
use App\Events\Accounts\ProfileRunResumed;
use App\Events\Accounts\ProfileRunStarted;
use App\Events\Accounts\ProfileRunSuspended;
use App\Profiles\Enums\ProfileRunStatus;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Profiles with their role, owning transition or sending files; EventProducerTest fails on a producer not
 * listed. AccountsChanged projects the row facts the Accounts page shows and the challenge a host publishes, which
 * writes a cache entry and no row.
 */
return [
    AccountRenamed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::rename',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AccountRenamed('claude-code', 'account'),
    ],
    ProfileRevisionRevoked::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Profiles/Commands/RevokeProfiles/RevokeProfilesHandler.php',
        ],
    ],
    AccountRemoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Account::finishRemoval',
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
    ProfileRunResumed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRun::resumeAfter',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRunResumed('run'),
    ],
    ProfileRunFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRun::finish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRunFinished('run', ProfileRunStatus::cases()[0]),
    ],
];
