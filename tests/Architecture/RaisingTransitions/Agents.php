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
    'ProfileRevisionHold::markReconciledAt',
    'DriverApproval::approveBuilds',
    'AgentSession::recordSkills',
    'AgentSession::endAt',
    'AgentSession::recordHeartbeatAt',
    'StopCheck::settle',
    'StopCheck::certify',
];
