<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use Domain\Projects\Http\Dialogs\AddProjectStepDialog;

/**
 * A step of connecting GitHub and choosing a repository, opened from adding a project or an integration.
 */
abstract class GithubStepDialog extends AddProjectStepDialog {}
