<?php

declare(strict_types=1);

use App\Events\Agents\AgentToolCallDropped;
use App\Events\Agents\PendingAgentMessageDelivered;
use App\Events\Agents\SubagentAssignmentCancelled;
use App\Events\Agents\SubagentAssignmentClosed;
use App\Events\Agents\SubagentBriefCharged;
use App\Events\Agents\SubagentJobAcknowledged;
use App\Events\Agents\SubagentJobCleanupFinished;
use App\Events\Agents\SubagentJobCleanupScheduled;
use App\Events\Agents\SubagentJobSessionOpened;
use App\Events\Agents\SubagentJobSessionStartScheduled;
use App\Events\Agents\SubagentJobSettled;
use App\Events\Agents\SubagentOriginDelivered;
use App\Events\Agents\SubagentProfileReleased;
use App\Events\Agents\SubagentWaitChanged;
use App\Events\Sessions\ActivityRecorded;
use App\Events\Sessions\AgentFocusCleared;
use App\Events\Sessions\AgentFocusMoved;
use App\Events\Sessions\AgentProjectAssigned;
use App\Events\Sessions\AgentProjectChangeApplied;
use App\Events\Sessions\AgentProjectChangeCancelled;
use App\Events\Sessions\AgentProjectChangeFailed;
use App\Events\Sessions\AgentProjectChangeReplaced;
use App\Events\Sessions\AgentProjectChangeRequested;
use App\Events\Sessions\AgentProjectGrantRevoked;
use App\Events\Sessions\AgentRetired;
use App\Events\Sessions\AgentRuntimeAdopted;
use App\Events\Sessions\AgentSessionEnded;
use App\Events\Sessions\AgentSessionHeartbeatRecorded;
use App\Events\Sessions\AgentStartChoiceMade;
use App\Events\Sessions\AgentWorkspaceLeft;
use App\Events\Sessions\AgentWorkspaceSelected;
use App\Events\Sessions\SessionClosed;
use App\Events\Sessions\SessionDepartureRequested;
use App\Events\Sessions\SessionOpened;
use App\Events\Sessions\SessionSettingsChanged;
use App\Events\Sessions\SessionSkillsHanded;
use App\Events\Sessions\SessionTokenIssued;
use App\Events\Sessions\SessionTokenRevoked;
use App\Events\Sessions\SessionTokenRotated;
use App\Events\Sessions\SessionTurnChanged;
use App\Events\Sessions\SessionTurnPromptAccepted;
use App\Events\Sessions\SessionTurnRecorded;
use App\Events\Sessions\StartSettingsRequested;
use App\Events\Sessions\StopCheckCertified;
use App\Events\Sessions\StopCheckOpened;
use App\Events\Sessions\StopCheckSettled;
use App\Events\Sessions\StopHoldReleased;
use App\Events\Sessions\TurnWorkArrived;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Enums\TurnStatus;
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
    AgentWorkspaceSelected::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::workIn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentWorkspaceSelected('agent', 'project', 'grant'),
    ],
    AgentWorkspaceLeft::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Agent::leaveWorkspace',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentWorkspaceLeft('agent', 'project'),
    ],
    AgentProjectGrantRevoked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectGrant::revoke',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentProjectGrantRevoked('grant', 'agent', 'project'),
    ],
    AgentProjectChangeApplied::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentProjectChange::apply',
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
    SessionClosed::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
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
            'app/Agents/Commands/OpenSubagentSession/OpenSubagentSessionHandler.php',
            'app/Agents/Commands/DeliverSubagentOutcome/DeliverSubagentOutcomeHandler.php',
            'app/Agents/SubagentReportService.php',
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
        'owner' => 'SessionTurn::acceptPrompt',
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
    SessionSkillsHanded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentSession::handSkills',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SessionSkillsHanded('session', 'generation', ['journal']),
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
    SubagentJobSettled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::settle',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobSettled('job', 'parent', 'child'),
    ],
    SubagentWaitChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentWait::raiseChanged',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentWaitChanged('wait', 'assignment', 'work', 1),
    ],
    SubagentAssignmentClosed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentAssignment::close',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentAssignmentClosed('assignment', 'root'),
    ],
    SubagentOriginDelivered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentOrigin::markDelivered',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentOriginDelivered('origin', 'job'),
    ],
    SubagentAssignmentCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentAssignment::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentAssignmentCancelled('assignment', 'root'),
    ],
    SubagentBriefCharged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentAssignment::chargeBrief',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentBriefCharged('assignment', 'root'),
    ],
    SubagentJobAcknowledged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::acknowledge',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobAcknowledged('job'),
    ],
    SubagentJobSessionStartScheduled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::scheduleSessionStart',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobSessionStartScheduled('job'),
    ],
    SubagentJobSessionOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::markSessionOpened',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobSessionOpened('job'),
    ],
    SubagentJobCleanupScheduled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::scheduleCleanup',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobCleanupScheduled('job'),
    ],
    SubagentJobCleanupFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentJob::finishCleanup',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentJobCleanupFinished('job'),
    ],
    SubagentProfileReleased::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SubagentProfileReservation::release',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SubagentProfileReleased('profile', 'job'),
    ],
];
