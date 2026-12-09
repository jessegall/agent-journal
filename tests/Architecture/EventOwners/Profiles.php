<?php

declare(strict_types=1);

use App\Accounts\Enums\SignInStatus;
use App\Accounts\Events\AccountAdded;
use App\Accounts\Events\AccountRemoved;
use App\Accounts\Events\AccountRenamed;
use App\Accounts\Events\AccountsChanged;
use App\Accounts\Events\AccountSignedIn;
use App\Accounts\Events\AccountStartDefaultsChanged;
use App\Accounts\Events\SignInAttemptChanged;
use App\Drivers\DriverKey;
use App\Sessions\Support\StartProfileKey;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Events\ProfileActivated;
use Domain\Profiles\Events\ProfileDraftChanged;
use Domain\Profiles\Events\ProfileRetired;
use Domain\Profiles\Events\ProfileRevisionRevoked;
use Domain\Profiles\Events\ProfileRevisionUsed;
use Domain\Profiles\Events\ProfileRunFinished;
use Domain\Profiles\Events\ProfileRunStarted;
use Domain\Profiles\Events\ProfileRunSuspended;
use Domain\Scripts\Events\ScriptEditorBindingChanged;
use Domain\Scripts\Events\ScriptEditorRemoved;
use Domain\Scripts\Events\ScriptTemplateChanged;
use Domain\Scripts\Events\ScriptTestProgressed;
use Domain\Scripts\Events\ScriptTestQueued;
use Domain\Scripts\Models\ScriptTemplate;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Profiles with their role, owning transition or sending files; EventProducerTest fails on a producer not
 * listed.
 */
return [
    ScriptTemplateChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ScriptTemplate::create', 'ScriptTemplate::rename', 'ScriptTemplate::remove'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ScriptTemplateChanged(new RecordIdentity(ScriptTemplate::linkType(), '01arz3ndektsv4rrffq69g5fav')),
    ],
    ScriptTestQueued::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ScriptTestRun::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ScriptTestQueued('run', 'agent'),
    ],
    ScriptTestProgressed::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ScriptTestRun::advance', 'ScriptTestRun::cancel'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ScriptTestProgressed('run', 'agent'),
    ],
    ProfileDraftChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => [
            'ProfileDraft::replaceWorkingSource',
            'ProfileDraft::keepRevision',
            'ProfileDraft::stageSettings',
            'ProfileDraft::finishSettings',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileDraftChanged(StartProfileKey::fromString('agent'), 1, 0),
    ],
    AccountAdded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Account::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AccountAdded('account', DriverKey::fromString('claude')),
    ],
    AccountRenamed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Account::rename',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AccountRenamed('claude-code', DriverKey::fromString('claude')),
    ],
    AccountsChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Accounts/Listeners/NotifyAccountsPage.php',
        ],
    ],
    AccountSignedIn::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Account::signInAgain',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AccountSignedIn('account', DriverKey::fromString('claude')),
    ],
    AccountStartDefaultsChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Account::setStartDefaults',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AccountStartDefaultsChanged('account', DriverKey::fromString('claude')),
    ],
    SignInAttemptChanged::class => [
        'role' => EventRole::RecordFact,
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
        'builders' => [],
        'sample' => fn () => new SignInAttemptChanged('attempt', DriverKey::fromString('claude'), SignInStatus::Waiting),
    ],
    ProfileRevisionRevoked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProfileRevisionRetirement::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRevisionRevoked(StartProfileKey::fromString('agent'), 1, 'revision'),
    ],
    AccountRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Account::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AccountRemoved('claude-code', DriverKey::fromString('claude')),
    ],
    ProfileRetired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Profile::retire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRetired('profile'),
    ],
    ProfileRunStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProfileRun::startOn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRunStarted('run', 1),
    ],
    ProfileRunSuspended::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProfileRun::suspendOn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRunSuspended('run', 1),
    ],
    ProfileRunFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProfileRun::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRunFinished('run', ProfileRunStatus::cases()[0]),
    ],
    ScriptEditorBindingChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ScriptEditorBinding::saveChange',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ScriptEditorBindingChanged('binding', 'agent'),
    ],
    ScriptEditorRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ScriptEditorBinding::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ScriptEditorRemoved('binding', 'agent'),
    ],
    ProfileActivated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Profile::activateAs',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileActivated('profile'),
    ],
    ProfileRevisionUsed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Profile::useRevision',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileRevisionUsed('profile', 'revision'),
    ],
];
