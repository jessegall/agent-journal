<?php

declare(strict_types=1);

/**
 * The Agents transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'AgentFocus::clear',
    'AgentFocus::moveTo',
    'Agent::adoptRuntime',
    'Agent::retireAt',
    'SessionToken::issueFor',
    'SessionToken::rotateTo',
    'SessionToken::revokeAt',
    'AgentSession::endAt',
    'AgentSession::handSkills',
    'AgentSession::changeRunSettings',
    'AgentSession::runIn',
    'AgentSession::startTurn',
    'AgentSession::endTurn',
    'AgentSession::failTurn',
    'Agent::leaveWorkspace',
    'AgentProjectChange::create',
    'AgentProjectChange::apply',
    'AgentProjectChange::replace',
    'AgentProjectChange::cancel',
    'AgentProjectChange::fail',
    'AgentSession::requestDeparture',
    'AgentToolCall::drop',
    'PendingAgentMessage::consume',
    'SubagentAssignment::cancel',
    'SubagentAssignment::close',
    'SubagentJob::settle',
    'SubagentOrigin::markDelivered',
    'SubagentWait::release',
    'SessionTurn::create',
    'SessionTurn::run',
    'SessionTurn::exit',
    'SessionTurn::fail',
    'AgentSession::recordHeartbeatAt',
    'StopCheck::settle',
    'StopCheck::certify',
];
