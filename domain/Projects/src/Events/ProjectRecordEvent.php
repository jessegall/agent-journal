<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * Something changed in a project itself, so also in a list it stands in: its name, or where its files come from. The
 * copies agents work in and who holds a folder change no list.
 */
#[PlacedIn(Project::class, 'projectId')]
interface ProjectRecordEvent extends ProjectEvent {}
