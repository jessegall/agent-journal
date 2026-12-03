<?php

declare(strict_types=1);

/**
 * The Integrations transitions that raise facts, each called only inside a unit: a command handler, a required
 * listener or a model (ModelRaiseCallerTest).
 */
return [
    'GithubImport::request',
    'GithubImport::startCloning',
    'GithubImport::finish',
    'GithubImport::fail',
    'IntegrationAccount::hold',
    'IntegrationAccount::disconnect',
    'GithubHandover::issue',
    'GithubHandover::handOver',
];
