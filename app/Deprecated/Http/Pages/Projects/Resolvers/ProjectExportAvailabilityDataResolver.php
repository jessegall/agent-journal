<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the owner's current open request to add a folder, or none: what a dialog compares with the request it
 * shows to learn that one was issued, replaced or ended.
 *
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class ProjectExportAvailabilityDataResolver extends PageDataResolver
{
    protected function resolveValue(): string|null
    {
        $attempt = ProjectExportAttemptResolver::liveForActor()->resolve();

        if ($attempt === null) {
            return null;
        }

        return $attempt->id;
    }
}
