<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\DockerAction;

/**
 * What the owner does with the project's own Docker.
 */
final class ChangeProjectDockerData extends JournalData
{
    public function __construct(public readonly DockerAction $action) {}
}
