<?php

declare(strict_types=1);

use App\Agents\Enums\DispatchDecision;
use App\Events\Agents\AgentDispatchDecided;
use App\Events\Sessions\AccountUseChanged;
use App\Events\Sessions\ActivityRecorded;
use App\Events\Sessions\AgentFocusCleared;
use App\Events\Sessions\AgentFocusMoved;
use App\Events\Sessions\AgentProjectAccessRevised;
use App\Events\Sessions\AgentProjectAssigned;
use App\Events\Sessions\AgentProjectChangeApplied;
use App\Events\Sessions\AgentProjectChangeCancelled;
use App\Events\Sessions\AgentProjectChangeFailed;
use App\Events\Sessions\AgentProjectChangeReplaced;
use App\Events\Sessions\AgentProjectChangeRequested;
use App\Events\Sessions\AgentProjectGrantRevoked;
use App\Events\Sessions\AgentProjectUnassigned;
use App\Events\Sessions\AgentRetired;
use App\Events\Sessions\AgentRuntimeAdopted;
use App\Events\Sessions\AgentRuntimeClosed;
use App\Events\Sessions\AgentRuntimeConfirmedAlive;
use App\Events\Sessions\AgentRuntimeConversationChosen;
use App\Events\Sessions\AgentRuntimeEffortApplied;
use App\Events\Sessions\AgentRuntimeHostChanged;
use App\Events\Sessions\AgentRuntimeModelApplied;
use App\Events\Sessions\AgentRuntimeProcessGenerationAdvanced;
use App\Events\Sessions\AgentRuntimeReassigned;
use App\Events\Sessions\AgentRuntimeSettingsObserved;
use App\Events\Sessions\AgentRuntimeStarted;
use App\Events\Sessions\AgentRuntimeStartGrantClaimed;
use App\Events\Sessions\AgentRuntimeStartGrantHeld;
use App\Events\Sessions\AgentRuntimeStartProven;
use App\Events\Sessions\AgentRuntimeStopRequested;
use App\Events\Sessions\AgentSessionConversationEntered;
use App\Events\Sessions\AgentSessionDriverImageFrozen;
use App\Events\Sessions\AgentSessionDriverLabelKept;
use App\Events\Sessions\AgentSessionEnded;
use App\Events\Sessions\AgentSessionExitConfirmed;
use App\Events\Sessions\AgentSessionHeartbeatRecorded;
use App\Events\Sessions\AgentSessionSelectionUsed;
use App\Events\Sessions\AgentSessionSkillsGenerated;
use App\Events\Sessions\AgentStartChoiceMade;
use App\Events\Sessions\AgentWorkspaceSelected;
use App\Events\Sessions\ClosingWordsKeptPrivate;
use App\Events\Sessions\ClosingWordsOffered;
use App\Events\Sessions\DriverBuildsApproved;
use App\Events\Sessions\DriverTurnFinished;
use App\Events\Sessions\ProfileRevisionHoldReconciled;
use App\Events\Sessions\RetryAttemptClaimed;
use App\Events\Sessions\RetryAttemptScheduled;
use App\Events\Sessions\SessionClosed;
use App\Events\Sessions\SessionOpened;
use App\Events\Sessions\SessionProcessCancelled;
use App\Events\Sessions\SessionProcessClaimed;
use App\Events\Sessions\SessionProcessOutputAdvanced;
use App\Events\Sessions\SessionProcessRegistered;
use App\Events\Sessions\SessionProcessSeenRunning;
use App\Events\Sessions\SessionProcessStopped;
use App\Events\Sessions\SessionRequestRefused;
use App\Events\Sessions\SessionStateChanged;
use App\Events\Sessions\SessionTokenIssued;
use App\Events\Sessions\SessionTokenRevoked;
use App\Events\Sessions\SessionTokenRotated;
use App\Events\Sessions\StartAccepted;
use App\Events\Sessions\StartIdentityBecameUncertain;
use App\Events\Sessions\StartIdentityBound;
use App\Events\Sessions\StartIdentityPrepared;
use App\Events\Sessions\StartIntentForgotten;
use App\Events\Sessions\StartRefused;
use App\Events\Sessions\StartSessionOpened;
use App\Events\Sessions\StartSettingsRequested;
use App\Events\Sessions\StartVerificationCancelled;
use App\Events\Sessions\StopCheckCertified;
use App\Events\Sessions\StopCheckConditionsInstructed;
use App\Events\Sessions\StopCheckOpened;
use App\Events\Sessions\StopCheckSettled;
use App\Events\Sessions\TerminalTakeSent;
use App\Sessions\Enums\StopCheckStatus;
use App\Support\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Agents with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AgentProjectAssigned::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::assignWorkspace',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectAssigned('agent', 'project', 'global', '/projects/books'),
    ],
    AgentProjectAccessRevised::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::reviseProjectAccess',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectAccessRevised('agent', 2),
    ],
    AgentWorkspaceSelected::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::workIn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentWorkspaceSelected('agent', 'project', 'grant'),
    ],
    AgentProjectGrantRevoked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectGrant::revoke',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectGrantRevoked('grant', 'agent', 'project'),
    ],
    AgentProjectUnassigned::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::unassignProject',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectUnassigned('agent', 'project'),
    ],
    AgentProjectChangeApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::markApplied',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectChangeApplied('change', 'agent'),
    ],
    AgentProjectChangeCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectChangeCancelled('change', 'agent'),
    ],
    AgentProjectChangeFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::fail',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectChangeFailed('change', 'agent', 'reason'),
    ],
    AgentProjectChangeReplaced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::replace',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectChangeReplaced('change', 'agent'),
    ],
    AgentProjectChangeRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectChangeRequested('change', 'agent'),
    ],
    ActivityRecorded::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Agents/ActivityLog.php',
        ],
    ],
    SessionStateChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
        ],
    ],
    AccountUseChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Agents/Commands/RetireAgent/RetireAgentHandler.php',
        ],
    ],
    AgentRuntimeReassigned::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
        ],
    ],
    SessionClosed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
        ],
    ],
    SessionOpened::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
        ],
    ],
    StartAccepted::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Agents/Commands/StartAgent/StartAgentHandler.php',
        ],
    ],
    StartSettingsRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
        ],
    ],
    StartRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::refuse',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartRefused('agent', 'session', 'it cannot start here', new DateTimeImmutable('2026-01-01'), 'start'),
    ],
    SessionProcessOutputAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::advanceOutputGeneration',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessOutputAdvanced('start', 2),
    ],
    SessionProcessSeenRunning::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::recordRunning',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessSeenRunning('start', 'execution'),
    ],
    SessionProcessStopped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::stopAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessStopped('start'),
    ],
    SessionProcessClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::claim',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessClaimed('start'),
    ],
    SessionProcessCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::cancelPending',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessCancelled('start'),
    ],
    AgentRuntimeAdopted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::adoptRuntime',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeAdopted('agent', 'session', 2),
    ],
    AgentFocusCleared::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentFocus::clear',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentFocusCleared('agent', 'tasks.task', 'task'),
    ],
    AgentFocusMoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentFocus::moveTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentFocusMoved('agent', 'tasks.task', 'task'),
    ],
    AgentRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::retireAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRetired('agent'),
    ],
    AgentRuntimeStopRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::markStopping',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeStopRequested('runtime', 'session'),
    ],
    AgentRuntimeClosed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::closeAfterExit',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeClosed('runtime'),
    ],
    AgentRuntimeStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::begin',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeStarted('runtime'),
    ],
    AgentRuntimeConfirmedAlive::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::confirmAlive',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeConfirmedAlive('runtime'),
    ],
    AgentRuntimeSettingsObserved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::observeSettings',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeSettingsObserved('runtime'),
    ],
    AgentRuntimeStartGrantHeld::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::holdStartGrant',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeStartGrantHeld('runtime'),
    ],
    AgentRuntimeStartGrantClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::claimStartGrant',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeStartGrantClaimed('runtime'),
    ],
    AgentRuntimeModelApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::recordAppliedModel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeModelApplied('runtime'),
    ],
    AgentRuntimeEffortApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::recordAppliedEffort',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeEffortApplied('runtime'),
    ],
    AgentRuntimeHostChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::reassignTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeHostChanged('runtime', 'host', 2),
    ],
    SessionTokenIssued::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionToken::issueFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTokenIssued('token', 'session'),
    ],
    SessionTokenRotated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionToken::rotateTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTokenRotated('token'),
    ],
    SessionTokenRevoked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionToken::revokeAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTokenRevoked('token'),
    ],
    ProfileRevisionHoldReconciled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProfileRevisionHold::markReconciledAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileRevisionHoldReconciled('hold'),
    ],
    DriverBuildsApproved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverApproval::approveBuilds',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverBuildsApproved('approval'),
    ],
    TerminalTakeSent::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::sendTakeWith',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalTakeSent('grant', 'request'),
    ],
    AgentSessionSelectionUsed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::useSelection',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionSelectionUsed('session', 'request'),
    ],
    AgentSessionSkillsGenerated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::recordSkills',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionSkillsGenerated('session', 'generation', ['skill']),
    ],
    AgentSessionConversationEntered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::enterConversation',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionConversationEntered('session'),
    ],
    AgentSessionDriverLabelKept::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::keepDriverLabel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionDriverLabelKept('session', 'label'),
    ],
    AgentSessionDriverImageFrozen::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::freezeDriverImage',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionDriverImageFrozen('session', 'image'),
    ],
    AgentSessionEnded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::endUnconfirmedAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionEnded('session'),
    ],
    AgentSessionExitConfirmed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::confirmExitAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionExitConfirmed('session'),
    ],
    AgentSessionHeartbeatRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::recordHeartbeatAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionHeartbeatRecorded('session'),
    ],
    StartIdentityPrepared::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::prepareIdentity',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartIdentityPrepared('start'),
    ],
    StartIdentityBound::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::bindIdentity',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartIdentityBound('start', 'native'),
    ],
    StartIdentityBecameUncertain::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::markIdentityUncertain',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartIdentityBecameUncertain('start'),
    ],
    StartVerificationCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::cancelVerification',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartVerificationCancelled('start'),
    ],
    StartSessionOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::startedAs',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartSessionOpened('start', 'agent', 'session', new RecordIdentity('helpers.helper-job', (string) Str::ulid())),
    ],
    SessionRequestRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::refuseFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionRequestRefused('start', 'reason'),
    ],
    StartIntentForgotten::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionRequest::forgetIntent',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartIntentForgotten('start'),
    ],
    StopCheckSettled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'StopCheck::settle',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StopCheckSettled('attempt', 'session', StopCheckStatus::cases()[0], 'outcome'),
    ],
    StopCheckOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'StopCheck::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StopCheckOpened('attempt', 'session'),
    ],
    StopCheckConditionsInstructed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'StopCheck::runUnder',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StopCheckConditionsInstructed('attempt', 'order'),
    ],
    StopCheckCertified::class => [
        'role' => EventRole::RowFact,
        'owner' => 'StopCheck::certify',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StopCheckCertified('attempt'),
    ],
    DriverTurnFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverTurn::finish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverTurnFinished('turn', 'outcome'),
    ],
    ClosingWordsOffered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverTurn::offerClosingWords',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ClosingWordsOffered('turn'),
    ],
    ClosingWordsKeptPrivate::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverTurn::keepClosingWordsPrivate',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ClosingWordsKeptPrivate('turn'),
    ],
    AgentRuntimeConversationChosen::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::chooseConversation',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeConversationChosen('runtime'),
    ],
    AgentRuntimeStartProven::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::proveStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeStartProven('runtime'),
    ],
    AgentRuntimeProcessGenerationAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::beginProcessGeneration',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeProcessGenerationAdvanced('runtime', 2),
    ],
    SessionProcessRegistered::class => [
        'role' => EventRole::RowFact,
        'owner' => ['SessionProcess::createForAccount', 'SessionProcess::createForMachineLogin'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProcessRegistered('start', 'session'),
    ],
    AgentStartChoiceMade::class => [
        'role' => EventRole::RowFact,
        'owner' => ['AgentStartChoice::choose', 'AgentStartChoice::keepRunSettings'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStartChoiceMade('agent'),
    ],
    RetryAttemptScheduled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RetryAttempt::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RetryAttemptScheduled('attempt', 'session'),
    ],
    RetryAttemptClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RetryAttempt::claimDue',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RetryAttemptClaimed('attempt', 'session'),
    ],
    AgentDispatchDecided::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentDispatchRequest::decide',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentDispatchDecided('request', DispatchDecision::Approved),
    ],
];
