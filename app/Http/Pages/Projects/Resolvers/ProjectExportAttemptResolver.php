<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Models\ProjectExportAttempt;
use Spatie\LaravelData\Optional;

/**
 * The owner's open request to add a folder by its script, or none.
 *
 * @extends Resolver<ProjectExportAttemptData|Optional>
 */
final class ProjectExportAttemptResolver extends Resolver
{
    public function resolve(): ProjectExportAttemptData|Optional
    {
        $attempt = ProjectExportAttempt::findLiveOfActor();

        if ($attempt === null) {
            return Optional::create();
        }

        return ProjectExportAttemptData::from($attempt);
    }
}
