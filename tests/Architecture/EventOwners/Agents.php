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
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\AgentSessionHeartbeatRecorded;
use App\Sessions\Events\SessionClosed;
use App\Sessions\Events\SessionGitStartRecorded;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Events\SessionProjectChanged;
use App\Sessions\Events\SessionProjectReleased;
use App\Sessions\Events\SessionSettingsChanged;
use App\Sessions\Events\SessionSkillsHanded;
use App\Sessions\Events\SessionTokenIssued;
use App\Sessions\Events\SessionTokenRevoked;
use App\Sessions\Events\SessionTokenRotated;
use App\Sessions\Events\SessionTurnChanged;
use App\Sessions\Events\SessionTurnContainerReserved;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\SessionTurnStartClaimed;
use App\Sessions\Events\SessionTurnWatched;
use App\Sessions\Events\StartSettingsRequested;
use App\Sessions\Events\StopCheckCertified;
use App\Sessions\Events\StopCheckOpened;
use App\Sessions\Events\StopCheckSettled;
use App\Sessions\Events\StopHoldReleased;
use App\Sessions\Events\TerminalSessionRegistered;
use App\Sessions\Events\TurnDispatchClaimed;
use App\Sessions\Events\TurnDispatchFinished;
use App\Sessions\Events\TurnDispatchPostponed;
use App\Sessions\Events\TurnWorkArrived;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;
use Tests\Support\TestIds;

/**
 * The events of Agents with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AgentRestartRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRestart::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRestartRequested('restart', 'agent', 'session', 'turn', CarbonImmutable::now()),
    ],
    AgentRestartWidened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRestart::widen',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRestartWidened('restart', 'agent'),
    ],
    AgentRunKillRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRestart::markKillRequested',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRunKillRequested('restart', 'agent', 'session'),
    ],
    AgentRestartApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRestart::markApplied',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRestartApplied('restart', 'agent', 'session'),
    ],
    AgentRestartFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRestart::fail',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRestartFailed('restart', 'agent', 'session'),
    ],
    AgentProjectsChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::placeIn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectsChanged('agent', 'project', ['project'], 'global'),
    ],
    ActivityRecorded::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Agents/ActivityLog.php',
        ],
    ],
    SessionClosed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Agents/Models/AgentSession.php',
        ],
    ],
    SessionOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionOpened('agent', 'session'),
    ],
    StartSettingsRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
        ],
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
        'sample' => fn () => new AgentFocusCleared('agent', new RecordIdentity('tasks.task', TestIds::of(1))),
    ],
    AgentFocusMoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentFocus::moveTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentFocusMoved('agent', new RecordIdentity('tasks.task', TestIds::of(1))),
    ],
    AgentStopped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStop::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStopped('agent', 'parent', 'session', 'stop'),
    ],
    AgentRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::retireAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentRetired('agent'),
    ],
    AgentDeleted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::deleteAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentDeleted('agent'),
    ],
    TerminalSessionRegistered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::placeOnHostMachine',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TerminalSessionRegistered('session', 'folder'),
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
    SessionTurnChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => [
            'AgentSession::runIn',
            'AgentSession::startTurn',
            'AgentSession::endTurn',
            'AgentSession::failTurn',
        ],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnChanged('session', TurnStatus::Working),
    ],
    TurnWorkArrived::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Actors/ActorAttention.php',
            'app/Agents/AgentNotices.php',
            'app/Scripts/States/ProfileScriptState.php',
        ],
    ],
    StopHoldReleased::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Sessions/Commands/ReleaseStopHold/ReleaseStopHoldHandler.php',
        ],
    ],
    SessionTurnPromptAccepted::class => [
        'role' => EventRole::RowFact,
        'owner' => ['SessionTurn::acceptPrompt', 'SessionTurn::observePrompt'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnPromptAccepted('turn', 'session'),
    ],
    SessionTurnRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => ['SessionTurn::create', 'SessionTurn::settleAs'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnRecorded('turn', 'session', SessionTurnStatus::Reserved),
    ],
    SessionSettingsChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::changeRunSettings',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionSettingsChanged('session'),
    ],
    SessionGitStartRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProject::recordGitStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionGitStartRecorded('session', 'commit', 'refs/heads/main'),
    ],
    SessionSkillsHanded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::handSkills',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionSkillsHanded('session', 'generation', ['journal'], ['journal']),
    ],
    AgentSessionEnded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::endAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionEnded('session'),
    ],
    AgentSessionHeartbeatRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::recordHeartbeatAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentSessionHeartbeatRecorded('session'),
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
    StopCheckCertified::class => [
        'role' => EventRole::RowFact,
        'owner' => 'StopCheck::certify',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new StopCheckCertified('attempt'),
    ],
    AgentStartChoiceMade::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStartChoice::choose',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStartChoiceMade('agent'),
    ],
    SessionDepartureRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::requestDeparture',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionDepartureRequested('session'),
    ],
    AgentToolCallDropped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentToolCall::drop',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentToolCallDropped('call', 'agent'),
    ],
    PendingAgentMessageDelivered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PendingAgentMessage::consume',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PendingAgentMessageDelivered('message', 'agent'),
    ],
    AgentProjectKept::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProject::keep',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectKept('agent', 'project'),
    ],
    AgentProjectLeft::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProject::leave',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectLeft('agent', 'project'),
    ],
    SessionProjectAdmitted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProject::admit',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProjectAdmitted(new SessionProjectVersion('row', 'session', 'project', 1), '/project'),
    ],
    SessionProjectChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProject::changeTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProjectChanged(new SessionProjectVersion('row', 'session', 'project', 2), '/project'),
    ],
    SessionProjectReleased::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionProject::release',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionProjectReleased(new SessionProjectVersion('row', 'session', 'project', 3)),
    ],
    AgentDispatchChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::setDispatch',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentDispatchChanged('agent'),
    ],
    SessionTurnContainerReserved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionTurn::reserveContainerStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnContainerReserved('turn', 'session'),
    ],
    TurnDispatchClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TurnDispatch::claim',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TurnDispatchClaimed('request'),
    ],
    TurnDispatchPostponed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TurnDispatch::waitUntil',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TurnDispatchPostponed('request'),
    ],
    TurnDispatchFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'TurnDispatch::finish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new TurnDispatchFinished('request'),
    ],
    SessionTurnStartClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionTurn::claimStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnStartClaimed('turn', 'session'),
    ],
    SessionTurnWatched::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SessionTurn::recordWatch',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionTurnWatched('turn', 'session'),
    ],
];
