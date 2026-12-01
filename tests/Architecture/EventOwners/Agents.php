<?php

declare(strict_types=1);

use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Enums\DispatchDecision;
use App\Events\Agents\AgentDispatchDecided;
use App\Events\Sessions\AccountSettingsRequested;
use App\Events\Sessions\AccountUseChanged;
use App\Events\Sessions\ActivityRecorded;
use App\Events\Sessions\AgentDriverTypePreferred;
use App\Events\Sessions\AgentFocusCleared;
use App\Events\Sessions\AgentFocusMoved;
use App\Events\Sessions\AgentHoldReleased;
use App\Events\Sessions\AgentImageRefused;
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
use App\Events\Sessions\AgentRuntimeHeld;
use App\Events\Sessions\AgentRuntimeHostChanged;
use App\Events\Sessions\AgentRuntimeModelApplied;
use App\Events\Sessions\AgentRuntimeObserved;
use App\Events\Sessions\AgentRuntimeProcessGenerationAdvanced;
use App\Events\Sessions\AgentRuntimeReassigned;
use App\Events\Sessions\AgentRuntimeSettingsObserved;
use App\Events\Sessions\AgentRuntimeStarted;
use App\Events\Sessions\AgentRuntimeStartGrantClaimed;
use App\Events\Sessions\AgentRuntimeStartGrantHeld;
use App\Events\Sessions\AgentRuntimeStartProven;
use App\Events\Sessions\AgentRuntimeStopRequested;
use App\Events\Sessions\AgentScratchHostKept;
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
use App\Events\Sessions\DriverFailed;
use App\Events\Sessions\DriverRequestAccepted;
use App\Events\Sessions\DriverRequestApplied;
use App\Events\Sessions\DriverRequestAttemptStarted;
use App\Events\Sessions\DriverRequestCancelled;
use App\Events\Sessions\DriverRequestFailed;
use App\Events\Sessions\DriverRequestGivenBack;
use App\Events\Sessions\DriverRequestHeld;
use App\Events\Sessions\DriverRequestMarkedUnavailable;
use App\Events\Sessions\DriverRequestMarkedUncertain;
use App\Events\Sessions\DriverRequestPayloadForgotten;
use App\Events\Sessions\DriverRequestRecovered;
use App\Events\Sessions\DriverRequestRefusalRecorded;
use App\Events\Sessions\DriverRequestRepaired;
use App\Events\Sessions\DriverRequestResolvedAsNotApplied;
use App\Events\Sessions\DriverRequestRetried;
use App\Events\Sessions\DriverRequestScriptProgressed;
use App\Events\Sessions\DriverRequestStaged;
use App\Events\Sessions\DriverRequestSuperseded;
use App\Events\Sessions\DriverRequestSuspectedDuplicate;
use App\Events\Sessions\DriverRequestTurnAcknowledged;
use App\Events\Sessions\DriverRequestTurnClaimed;
use App\Events\Sessions\DriverSwitchCancelled;
use App\Events\Sessions\DriverSwitchConfirmed;
use App\Events\Sessions\DriverSwitchPreflighted;
use App\Events\Sessions\DriverSwitchRefused;
use App\Events\Sessions\DriverSwitchStartFailed;
use App\Events\Sessions\DriverSwitchStartRequested;
use App\Events\Sessions\DriverSwitchStopped;
use App\Events\Sessions\DriverSwitchStopRequested;
use App\Events\Sessions\DriverTurnFinished;
use App\Events\Sessions\MenuEntryMarkedStale;
use App\Events\Sessions\MenuEntryProven;
use App\Events\Sessions\MenuEntrySuperseded;
use App\Events\Sessions\MenuEntryUsed;
use App\Events\Sessions\NavigationRequestAbandoned;
use App\Events\Sessions\NavigationRequestAnswered;
use App\Events\Sessions\NavigationRequestCancelled;
use App\Events\Sessions\NavigationRequestExpired;
use App\Events\Sessions\NavigationRequestInterrupted;
use App\Events\Sessions\NavigationRequestProofGiven;
use App\Events\Sessions\NavigationRequestProofRefused;
use App\Events\Sessions\NavigationRequestProven;
use App\Events\Sessions\NavigationRequestSaved;
use App\Events\Sessions\NavigationRequestScreenShown;
use App\Events\Sessions\ProfileRevisionHoldReconciled;
use App\Events\Sessions\RetryAttemptClaimed;
use App\Events\Sessions\RetryAttemptScheduled;
use App\Events\Sessions\RetryAttemptSettled;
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
use App\Events\Sessions\StartRefusedWithoutAccount;
use App\Events\Sessions\StartSessionOpened;
use App\Events\Sessions\StartSettingsRequested;
use App\Events\Sessions\StartVerificationCancelled;
use App\Events\Sessions\StopCheckCertified;
use App\Events\Sessions\StopCheckConditionsInstructed;
use App\Events\Sessions\StopCheckOpened;
use App\Events\Sessions\StopCheckSettled;
use App\Events\Sessions\TerminalGrantGivenBack;
use App\Events\Sessions\TerminalGrantIssued;
use App\Events\Sessions\TerminalGrantRefused;
use App\Events\Sessions\TerminalGrantReleased;
use App\Events\Sessions\TerminalGrantRenewed;
use App\Events\Sessions\TerminalGrantRetired;
use App\Events\Sessions\TerminalGrantSequenceTaken;
use App\Events\Sessions\TerminalTakeSent;
use App\Events\Sessions\TerminalViewClosed;
use App\Events\Sessions\TerminalViewFollowed;
use App\Processes\Enums\RuntimeActivity;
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
    AgentScratchHostKept::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::keepScratchHost',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentScratchHostKept('agent', 'host'),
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
    AccountSettingsRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'app/Sessions/StartExtensionRequests.php',
        ],
    ],
    SessionStateChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Agents/Drivers/Commands/NotifyRequestProgress/NotifyRequestProgressHandler.php',
            'app/Agents/Commands/NotifyRunning/NotifyRunningHandler.php',
            'app/Agents/Drivers/Commands/NotifyRuntimeActivity/NotifyRuntimeActivityHandler.php',
            'app/Agents/Commands/NotifyRuntimeExit/NotifyRuntimeExitHandler.php',
            'app/Agents/Drivers/Commands/NotifyStopped/NotifyStoppedHandler.php',
        ],
    ],
    AccountUseChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Sessions/PendingStartRegistration.php',
            'app/Accounts/Commands/CancelAccountStarts/CancelAccountStartsHandler.php',
            'app/Accounts/Commands/PauseAccountStarts/PauseAccountStartsHandler.php',
            'app/Agents/Drivers/Commands/NotifyStopped/NotifyStoppedHandler.php',
            'app/Agents/Commands/RetireAgent/RetireAgentHandler.php',
            'app/Accounts/Commands/ConfirmAccountStartsEnded/ConfirmAccountStartsEndedHandler.php',
        ],
    ],
    AgentImageRefused::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/CommandMiddleware/SaveStartReceipt.php',
        ],
    ],
    AgentHoldReleased::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Sessions/Commands/ResumeAgent/ResumeAgentHandler.php',
        ],
    ],
    AgentRuntimeReassigned::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Agents/Commands/ReassignAgentRuntime/ReassignAgentRuntimeHandler.php',
        ],
    ],
    DriverRequestRecovered::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Agents/DriverRequestLedger.php',
        ],
    ],
    DriverSwitchStopped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::markStopped',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchStopped('switch'),
    ],
    DriverFailed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Agents/Drivers/Commands/NotifyRequestProgress/NotifyRequestProgressHandler.php',
            'app/Agents/RecordDriverFailure.php',
        ],
    ],
    SessionClosed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Sessions/StartHeartbeats.php',
            'app/Sessions/StartSessions.php',
        ],
    ],
    SessionOpened::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Sessions/StartSessions.php',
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
            'app/Sessions/StartSessions.php',
        ],
    ],
    StartRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProcess::refuse',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StartRefused('agent', 'session', 'it cannot start here', new DateTimeImmutable('2026-01-01'), 'start'),
    ],
    StartRefusedWithoutAccount::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/CommandMiddleware/AnnounceUnavailableStart.php',
        ],
    ],
    DriverSwitchPreflighted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::markPreflighted',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchPreflighted('switch'),
    ],
    DriverSwitchRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::refuse',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchRefused('switch', 'the build is missing'),
    ],
    DriverSwitchStopRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::beginStopping',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchStopRequested('switch'),
    ],
    DriverSwitchStartRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::beginStarting',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchStartRequested('switch', 'session'),
    ],
    DriverSwitchConfirmed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::confirm',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchConfirmed('switch'),
    ],
    DriverSwitchStartFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::failStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchStartFailed('switch', 'the start timed out'),
    ],
    DriverSwitchCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverSwitch::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverSwitchCancelled('switch', null),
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
    AgentDriverTypePreferred::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::preferDriverType',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentDriverTypePreferred('agent', DriverType::Headless),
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
    AgentRuntimeHeld::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::pauseFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeHeld('runtime', PauseReason::None),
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
    AgentRuntimeObserved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRuntime::recordObservation',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRuntimeObserved('runtime', RuntimeActivity::Starting, 1),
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
    MenuEntryUsed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MenuEntry::used',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MenuEntryUsed('entry'),
    ],
    MenuEntrySuperseded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MenuEntry::supersededBy',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MenuEntrySuperseded('entry', 'newer'),
    ],
    TerminalTakeSent::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::sendTakeWith',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalTakeSent('grant', 'request'),
    ],
    TerminalGrantIssued::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::issue',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantIssued('grant'),
    ],
    TerminalGrantRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::refuse',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantRefused('grant'),
    ],
    TerminalGrantRenewed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::renew',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantRenewed('grant'),
    ],
    TerminalGrantGivenBack::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::release',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantGivenBack('grant', 'request'),
    ],
    TerminalGrantReleased::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::markReleased',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantReleased('grant'),
    ],
    TerminalGrantRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::retire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantRetired('grant', 'request'),
    ],
    TerminalGrantSequenceTaken::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalGrant::takeSequence',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalGrantSequenceTaken('grant', 1),
    ],
    TerminalViewFollowed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalView::follow',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalViewFollowed('view', 'runtime'),
    ],
    TerminalViewClosed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TerminalView::close',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalViewClosed('view'),
    ],
    MenuEntryProven::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MenuEntry::provenOn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MenuEntryProven('entry', '2.1.0'),
    ],
    MenuEntryMarkedStale::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MenuEntry::markStaleOn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MenuEntryMarkedStale('entry', '2.1.0'),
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
    DriverRequestAccepted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::accept',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestAccepted('request'),
    ],
    DriverRequestScriptProgressed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::recordScriptProgress',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestScriptProgressed('request'),
    ],
    DriverRequestGivenBack::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::releaseUntil',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestGivenBack('request'),
    ],
    DriverRequestStaged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::stage',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestStaged('request'),
    ],
    DriverRequestAttemptStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::beginApplying',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestAttemptStarted('request', 1),
    ],
    DriverRequestApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::markApplied',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestApplied('request'),
    ],
    DriverRequestRetried::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::retry',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestRetried('request'),
    ],
    DriverRequestSuspectedDuplicate::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::markPossibleDuplicateOf',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestSuspectedDuplicate('request', 'original'),
    ],
    DriverRequestHeld::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::hold',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestHeld('request', PauseReason::None),
    ],
    DriverRequestTurnClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::claimTurnRequest',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestTurnClaimed('request', 1),
    ],
    DriverRequestTurnAcknowledged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::acknowledgeTurnRequest',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestTurnAcknowledged('request', 1),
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
    DriverRequestRefusalRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::recordRefusal',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestRefusalRecorded('request'),
    ],
    DriverRequestPayloadForgotten::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::forgetPayload',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestPayloadForgotten('request'),
    ],
    DriverRequestResolvedAsNotApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::resolveAsNotApplied',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestResolvedAsNotApplied('request'),
    ],
    DriverRequestRepaired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::repairWith',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestRepaired('request', 'high'),
    ],
    DriverRequestSuperseded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::supersede',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestSuperseded('request'),
    ],
    DriverRequestCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestCancelled('request'),
    ],
    DriverRequestFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::fail',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestFailed('request'),
    ],
    DriverRequestMarkedUnavailable::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::markUnavailable',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestMarkedUnavailable('request'),
    ],
    DriverRequestMarkedUncertain::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DriverRequest::markUncertain',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DriverRequestMarkedUncertain('request'),
    ],
    NavigationRequestSaved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::savedAs',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestSaved('request'),
    ],
    NavigationRequestScreenShown::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::showScreen',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestScreenShown('request'),
    ],
    NavigationRequestAnswered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::answer',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestAnswered('request'),
    ],
    NavigationRequestProofGiven::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::prove',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestProofGiven('request'),
    ],
    NavigationRequestProofRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::refuseProof',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestProofRefused('request'),
    ],
    NavigationRequestProven::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::markProven',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestProven('request'),
    ],
    NavigationRequestAbandoned::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::abandon',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestAbandoned('request'),
    ],
    NavigationRequestInterrupted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::interrupt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestInterrupted('request'),
    ],
    NavigationRequestCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestCancelled('request'),
    ],
    NavigationRequestExpired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NavigationRequest::expire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NavigationRequestExpired('request'),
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
    RetryAttemptSettled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RetryAttempt::settle',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RetryAttemptSettled('attempt', RetryOutcome::Succeeded, 'session'),
    ],
];
