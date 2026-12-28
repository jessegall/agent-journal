<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * What a project chose of a plugin changed: whether it is on, or which release runs. A check of the plugin changes no
 * choice.
 */
#[PlacedIn(Project::class, 'projectId')]
interface ProjectPluginChoiceEvent extends PluginEvent {}
