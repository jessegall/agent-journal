<?php

declare(strict_types=1);

/**
 * The Connections transitions that raise facts, each called only inside a unit: a command handler, a required
 * listener or a model (ModelRaiseCallerTest).
 */
return [
    'ProjectExportAttempt::create',
    'ProjectExportAttempt::recordPath',
    'ProjectExportAttempt::confirm',
    'ProjectExportAttempt::confirmLink',
    'HostMachineFolder::create',
    'HostMachineFolder::remove',
    'ProjectExportAttempt::cancel',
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
