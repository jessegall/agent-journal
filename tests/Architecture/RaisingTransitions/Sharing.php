<?php

declare(strict_types=1);

/**
 * The Sharing transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'Share::activate',
    'Share::advanceScope',
    'Share::approveAs',
    'Share::create',
    'Share::expire',
    'Share::failActivation',
    'Share::revoke',
    'ShareGatewayConfiguration::create',
    'ShareGatewayConfiguration::disable',
    'ShareGatewayConfiguration::loseDefault',
    'ShareGatewayEndpoint::moveTo',
    'ShareGatewayEndpoint::recordHealthy',
    'ShareGatewayOperation::claimFor',
    'ShareGatewayOperation::finish',
    'SharePreview::consumeFor',
    'ShareGatewayOperation::releaseLease',
];
