<?php

declare(strict_types=1);

use App\Agents\Events\ActivityRecorded;
use App\Agents\Events\AgentDeleted;
use App\Agents\Events\AgentDispatchChanged;
use App\Agents\Events\AgentFocusCleared;
use App\Agents\Events\AgentFocusMoved;
use App\Agents\Events\AgentProjectKept;
use App\Agents\Events\AgentProjectLeft;
use App\Agents\Events\AgentProjectsChanged;
use App\Agents\Events\AgentRenamed;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Events\AgentRestartFailed;
use App\Agents\Events\AgentRestartRequested;
use App\Agents\Events\AgentRestartWidened;
use App\Agents\Events\AgentRetired;
use App\Agents\Events\AgentRunKillRequested;
use App\Agents\Events\AgentRuntimeAdopted;
use App\Agents\Events\AgentStartChoiceMade;
use App\Agents\Events\AgentStopped;
use App\Agents\Events\AgentToolCallDropped;
use App\Agents\Events\PendingAgentMessageDelivered;
use App\Agents\Events\SessionDepartureRequested;
use App\Sessions\Data\SessionProjectVersion;
use App\Sessions\Enums\DriverLifecycle;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\StopVerificationStatus;
use App\Sessions\Enums\TurnStage;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Events\AgentContainerReserved;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\AgentSessionHeartbeatRecorded;
use App\Sessions\Events\ProviderSessionRecoveryChosen;
use App\Sessions\Events\SessionClosed;
use App\Sessions\Events\SessionDriverRecorded;
use App\Sessions\Events\SessionGitStartRecorded;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Events\SessionProjectChanged;
use App\Sessions\Events\SessionProjectReleased;
use App\Sessions\Events\SessionSettingsChanged;
use App\Sessions\Events\SessionSkillsHanded;
use App\Sessions\Events\SessionSwitchRemembered;
use App\Sessions\Events\SessionTokenIssued;
use App\Sessions\Events\SessionTokenRevoked;
use App\Sessions\Events\SessionTokenRotated;
use App\Sessions\Events\SessionTurnChanged;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\SessionTurnStageRecorded;
use App\Sessions\Events\SessionTurnStartClaimed;
use App\Sessions\Events\SessionTurnWatched;
use App\Sessions\Events\StopHoldReleased;
use App\Sessions\Events\StopVerificationCertified;
use App\Sessions\Events\StopVerificationOpened;
use App\Sessions\Events\StopVerificationSettled;
use App\Sessions\Events\TerminalSessionRegistered;
use App\Sessions\Events\TurnDispatchClaimed;
use App\Sessions\Events\TurnDispatchFinished;
use App\Sessions\Events\TurnDispatchPostponed;
use App\Sessions\Events\TurnThinkingChanged;
use App\Sessions\Events\TurnWorkArrived;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;
use Tests\Support\TestId;

/**
 * The events of Agents with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AgentRestartRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentRestart::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRestartRequested('restart', 'agent', 'session', 'turn', CarbonImmutable::now()),
    ],
    AgentRestartWidened::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentRestart::widen',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRestartWidened('restart', 'agent'),
    ],
    AgentRunKillRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentRestart::markKillRequested',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRunKillRequested('restart', 'agent', 'session'),
    ],
    AgentRestartApplied::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentRestart::markApplied',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRestartApplied('restart', 'agent', 'session'),
    ],
    AgentRestartFailed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentRestart::fail',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRestartFailed('restart', 'agent', 'session'),
    ],
    AgentProjectsChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::workIn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentProjectsChanged('agent', 'project', ['project'], 'global', ['earlier']),
    ],
    ActivityRecorded::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Agents/Commands/RecordActivity/RecordActivityHandler.php',
        ],
    ],
    SessionClosed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Agents/Models/AgentSession.php',
        ],
    ],
    SessionOpened::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionOpened('agent', 'session'),
    ],
    AgentRuntimeAdopted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::adoptRuntime',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRuntimeAdopted('agent', 'session', 2),
    ],
    AgentFocusCleared::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentFocus::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentFocusCleared('agent', new RecordIdentity('tasks.task', TestId::of(1))),
    ],
    AgentFocusMoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentFocus::moveTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentFocusMoved('agent', new RecordIdentity('tasks.task', TestId::of(1))),
    ],
    AgentStopped::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStop::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStopped('agent', 'parent', 'session', 'stop'),
    ],
    AgentRenamed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::rename',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRenamed('subject', ['project']),
    ],
    AgentRetired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::retireAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentRetired('agent'),
    ],
    AgentDeleted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::deleteAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentDeleted('agent'),
    ],
    TerminalSessionRegistered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::runInHostFolder',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TerminalSessionRegistered('session', 'folder'),
    ],
    SessionTokenIssued::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionToken::issue',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTokenIssued('token', 'session'),
    ],
    SessionTokenRotated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionToken::rotateTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTokenRotated('token'),
    ],
    SessionTokenRevoked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionToken::revokeAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTokenRevoked('token'),
    ],
    SessionTurnChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => [
            'AgentSession::runIn',
            'AgentSession::startTurn',
            'AgentSession::endTurn',
            'AgentSession::failTurn',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnChanged('session', TurnStatus::Working),
    ],
    TurnWorkArrived::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Actors/Commands/RequestActorAttention/RequestActorAttentionHandler.php',
            'app/Agents/Commands/NotifyAgent/NotifyAgentHandler.php',
            'app/States/ScriptState.php',
        ],
    ],
    StopHoldReleased::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Sessions/Commands/ReleaseStopHold/ReleaseStopHoldHandler.php',
        ],
    ],
    SessionTurnPromptAccepted::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionTurn::acceptPrompt', 'SessionTurn::observePrompt'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnPromptAccepted('turn', 'session'),
    ],
    ProviderSessionRecoveryChosen::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionDriver::chooseRecovery'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProviderSessionRecoveryChosen('session', false),
    ],
    SessionDriverRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionDriver::settleAs'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionDriverRecorded('session', 'generation', DriverLifecycle::Ready),
    ],
    SessionTurnStageRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionTurn::recordStage'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnStageRecorded('turn', 'session', TurnStage::DriverReady),
    ],
    TurnThinkingChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionTurn::recordThinking'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TurnThinkingChanged('turn', 'session', 1, 'inbox'),
    ],
    SessionTurnRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SessionTurn::create', 'SessionTurn::settleAs'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnRecorded('turn', 'session', SessionTurnStatus::Reserved),
    ],
    SessionSettingsChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::changeRunSettings',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionSettingsChanged('session'),
    ],
    SessionGitStartRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionProject::recordGitStart',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionGitStartRecorded('session', 'commit', 'refs/heads/main'),
    ],
    SessionSkillsHanded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::handSkills',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionSkillsHanded('session', 'generation', ['journal'], ['journal']),
    ],
    AgentSessionEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::endAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentSessionEnded('session'),
    ],
    AgentSessionHeartbeatRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::recordHeartbeatAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentSessionHeartbeatRecorded('session'),
    ],
    StopVerificationSettled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'StopVerification::settle',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new StopVerificationSettled('attempt', 'session', StopVerificationStatus::cases()[0], 'outcome'),
    ],
    StopVerificationOpened::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'StopVerification::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new StopVerificationOpened('attempt', 'session'),
    ],
    StopVerificationCertified::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'StopVerification::certify',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new StopVerificationCertified('attempt'),
    ],
    AgentStartChoiceMade::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStartChoice::choose',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStartChoiceMade('agent'),
    ],
    SessionDepartureRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentSession::requestDeparture',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionDepartureRequested('session'),
    ],
    AgentToolCallDropped::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentToolCall::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentToolCallDropped('call', 'agent'),
    ],
    PendingAgentMessageDelivered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'PendingAgentMessage::consume',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new PendingAgentMessageDelivered('message', 'agent'),
    ],
    AgentProjectKept::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentProject::keep',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentProjectKept('agent', 'project'),
    ],
    AgentProjectLeft::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentProject::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentProjectLeft('agent', 'project'),
    ],
    SessionProjectAdmitted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionProject::admit',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionProjectAdmitted(new SessionProjectVersion('row', 'session', 'project', 1), '/project'),
    ],
    SessionProjectChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionProject::changeTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionProjectChanged(new SessionProjectVersion('row', 'session', 'project', 2), '/project'),
    ],
    SessionProjectReleased::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionProject::release',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionProjectReleased(new SessionProjectVersion('row', 'session', 'project', 3)),
    ],
    AgentDispatchChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Agent::setDispatch',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentDispatchChanged('agent'),
    ],
    AgentContainerReserved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionTurn::reserveContainerStart',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentContainerReserved('turn', 'session'),
    ],
    TurnDispatchClaimed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TurnDispatch::claim',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TurnDispatchClaimed('request'),
    ],
    TurnDispatchPostponed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TurnDispatch::waitUntil',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TurnDispatchPostponed('request'),
    ],
    TurnDispatchFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TurnDispatch::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TurnDispatchFinished('request'),
    ],
    SessionTurnStartClaimed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionTurn::claimStart',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnStartClaimed('turn', 'session'),
    ],
    SessionTurnWatched::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionTurn::recordWatch',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionTurnWatched('turn', 'session'),
    ],
    SessionSwitchRemembered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SessionSwitch::remember',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SessionSwitchRemembered('session'),
    ],
];
