<?php

declare(strict_types=1);

/**
 * The Connections transitions that raise facts, each called only inside a unit: a command handler, a required
 * listener or a model (ModelRaiseCallerTest).
 */
return [
    'Environment::create',
    'Environment::createForDefault',
    'Project::create',
    'ProjectFolder::verify',
    'ProjectFolder::remove',
    'ProjectFolder::retry',
    'ProjectFolder::checkAgain',
    'ProjectFolder::reattach',
    'ProjectFolder::fail',
    'ProjectWorktree::prepareFor',
    'ProjectWorktree::settle',
    'ProjectWorktree::startRemoving',
    'ProjectWorktree::settleRemoval',
];
