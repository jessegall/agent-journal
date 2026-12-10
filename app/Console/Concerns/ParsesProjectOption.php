<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use App\Http\Resolvers\Projects\KeyedProjectResolver;
use App\Projects\Models\Project;

/**
 * The project a command's --project option names by its key, or the local project when the option is left out.
 *
 * @deprecated
 */
trait ParsesProjectOption
{
    private function project(): Project
    {
        $key = $this->option('project');

        if (! $this->isKeyText($key)) {
            return KeyedProjectResolver::withKey(Project::localKey())->resolve();
        }

        return KeyedProjectResolver::withKey($key)->resolve();
    }

    /**
     * @phpstan-assert-if-true string $key
     */
    private function isKeyText(mixed $key): bool
    {
        return is_string($key);
    }
}
