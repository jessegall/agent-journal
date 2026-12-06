<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

/**
 * The records of the project the running command targets by its projectId, or of Global when it targets Global.
 */
final readonly class ProjectTargetScope extends ProjectScope
{
    public function __construct()
    {
        parent::__construct(new EntryValue('command.projectId'));
    }
}
