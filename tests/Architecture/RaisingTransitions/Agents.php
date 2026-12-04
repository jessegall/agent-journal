<?php

declare(strict_types=1);

/**
 * The Agents transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'SessionProject::release',
    'SessionProject::changeTo',
    'SessionProject::admit',
    'AgentProject::leave',
    'AgentProject::keep',
    'AgentFocus::clear',
    'AgentFocus::moveTo',
    'Agent::adoptRuntime',
    'Agent::retireAt',
    'Agent::deleteAt',
    'SessionToken::issueFor',
    'SessionToken::rotateTo',
    'SessionToken::revokeAt',
    'AgentSession::endAt',
    'AgentSession::placeOnHostMachine',
    'AgentSession::handSkills',
    'AgentSession::changeRunSettings',
    'AgentSession::runIn',
    'AgentSession::startTurn',
    'AgentSession::endTurn',
    'AgentSession::failTurn',
    'Agent::placeIn',
    'AgentRestart::create',
    'AgentRestart::widen',
    'AgentRestart::markKillAsked',
    'AgentRestart::markApplied',
    'AgentRestart::fail',
    'SessionProject::recordGitStart',
    'AgentSession::requestDeparture',
    'AgentStop::create',
    'AgentToolCall::drop',
    'PendingAgentMessage::consume',
    'SessionTurn::create',
    'SessionTurn::run',
    'SessionTurn::exit',
    'SessionTurn::fail',
    'AgentSession::recordHeartbeatAt',
    'StopCheck::settle',
    'StopCheck::certify',
    'Agent::setDispatch',
    'SessionTurn::reserveContainerStart',
    'SessionTurn::claimStart',
    'SessionTurn::recordWatch',
];
