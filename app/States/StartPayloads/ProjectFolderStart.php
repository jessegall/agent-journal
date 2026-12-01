<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;
use App\Values\StackTarget;

/**
 * The session whose agent switched projects and the folder its commands run in from now on.
 */
final readonly class ProjectFolderStart implements StartPayload
{
    public function __construct(public StackTarget $target, public string $folder) {}
}
