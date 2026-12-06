<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the project a ProjectTarget command targets, locked; a command that targets Global names no project.
 *
 * @phpstan-require-implements ProjectTarget
 */
trait ReadsProjectTarget
{
    /**
     * @return Option<Project>
     */
    public function readProjectTarget(): Option
    {
        $owner = $this->owner();

        if ($owner->isGlobal()) {
            return None::create();
        }

        return Some::create(ProjectResolver::locking()->oneById($owner->projectId())->resolve());
    }
}
