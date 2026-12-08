<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Projects\Data\ProjectExportAttemptData;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner's open request to add a folder by its script, or none.
 *
 * @extends PageDataResolver<ProjectExportAttemptData|null>
 */
#[Scoped]
final class ProjectExportAttemptDataResolver extends PageDataResolver
{
    protected function resolveValue(): ProjectExportAttemptData|null
    {
        $attempt = ProjectExportAttemptResolver::liveForActor()->resolve();

        if ($attempt === null) {
            return null;
        }

        return ProjectExportAttemptData::from($attempt);
    }
}
