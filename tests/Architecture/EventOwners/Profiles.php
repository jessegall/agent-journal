<?php

declare(strict_types=1);

use App\Accounts\Enums\SignInStatus;
use App\Accounts\Events\AccountAdded;
use App\Accounts\Events\AccountRemoved;
use App\Accounts\Events\AccountRenamed;
use App\Accounts\Events\AccountsChanged;
use App\Accounts\Events\AccountSignedIn;
use App\Accounts\Events\AccountStartDefaultsChanged;
use App\Accounts\Events\ProfileRetired;
use App\Accounts\Events\ProfileRevisionRevoked;
use App\Accounts\Events\SignInAttemptChanged;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Enums\ProfileRunStatus;
use App\Profiles\Events\ProfileDraftChanged;
use App\Profiles\Events\ProfileRunFinished;
use App\Profiles\Events\ProfileRunStarted;
use App\Profiles\Events\ProfileRunSuspended;
use App\Profiles\Events\ScriptEditorBindingChanged;
use App\Scripts\Events\ScriptTemplateChanged;
use App\Scripts\Events\ScriptTestProgressed;
use App\Scripts\Events\ScriptTestQueued;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Profiles with their role, owning transition or sending files; EventProducerTest fails on a producer not
 * listed.
 */
return [
    ScriptTemplateChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ScriptTemplate::create', 'ScriptTemplate::rename', 'ScriptTemplate::remove'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ScriptTemplateChanged(new RecordIdentity(ScriptTemplate::linkType(), '01arz3ndektsv4rrffq69g5fav')),
    ],
    ScriptTestQueued::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ScriptTestRun::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ScriptTestQueued('run'),
    ],
    ScriptTestProgressed::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ScriptTestRun::advance', 'ScriptTestRun::cancel'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ScriptTestProgressed('run'),
    ],
    ProfileDraftChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => [
            'ProfileDraft::replaceWorkingSource',
            'ProfileDraft::keepRevision',
            'ProfileDraft::stageSettings',
            'ProfileDraft::finishSettings',
        ],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileDraftChanged('agent', 1, 0),
    ],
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
            'app/Accounts/Listeners/NotifyAccountsPage.php',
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
            'SignInAttempt::takeReply',
            'SignInAttempt::complete',
            'SignInAttempt::end',
            'SignInAttempt::recordCleanup',
            'SignInAttempt::recordCredentialsPruned',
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
    ScriptEditorBindingChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ScriptEditorBinding::saveChange',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ScriptEditorBindingChanged('binding', 'agent'),
    ],
];
