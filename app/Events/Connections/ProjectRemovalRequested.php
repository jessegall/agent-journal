<?php

declare(strict_types=1);

namespace App\Events\Connections;

/**
 * The owner asks to remove a project: every agent that holds it answers first.
 */
final class ProjectRemovalRequested extends ProjectChangeRequested {}
