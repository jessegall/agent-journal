<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;

/**
 * The project a command's --project option names by its key, or the local project when the option is left out.
 */
trait ParsesProjectOption
{
    private function project(): Project
    {
        $key = $this->option('project');

        if (! $this->isKeyText($key)) {
            return ProjectResolver::withKey(Project::localKey())->one()->resolve();
        }

        return ProjectResolver::withKey($key)->one()->resolve();
    }

    /**
     * @phpstan-assert-if-true string $key
     */
    private function isKeyText(mixed $key): bool
    {
        return is_string($key);
    }
}
