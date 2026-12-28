<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * Work on the files of a project began or ended, so they are ready or not. How far it came in between is no such event.
 */
#[PlacedIn(Project::class, 'projectId')]
interface StorageWorkEvent extends ProjectEvent {}
