<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use App\Projects\Models\Project;
use App\Resolvers\Projects\KeyedProjectResolver;

/**
 * The project a command's --project option names by its key, or the local project when the option is left out.
 */
trait ReadsProjectOption
{
    private function project(): Project
    {
        $key = $this->option('project');

        if (! $this->isKeyText($key)) {
            return KeyedProjectResolver::of(Project::localKey())->resolve();
        }

        return KeyedProjectResolver::of($key)->resolve();
    }

    /** @phpstan-assert-if-true string $key */
    private function isKeyText(mixed $key): bool
    {
        return is_string($key);
    }
}
