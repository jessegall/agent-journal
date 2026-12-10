<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Data\ProjectExportAttemptData;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner's current open request to add a folder by its script, or none; found once, it names both the request the
 * page follows and the value it sends.
 *
 * @extends PageDataResolver<ProjectExportAttemptData|null>
 */
#[Scoped]
final class ProjectExportAttemptDataResolver extends PageDataResolver implements LiveSubject
{
    /**
     * The open request the page follows, by its id; none while the owner has none.
     */
    public function liveSubject(): string|null
    {
        $attempt = $this->resolve();

        if ($attempt === null) {
            return null;
        }

        return $attempt->id;
    }

    protected function resolveValue(): ProjectExportAttemptData|null
    {
        $attempt = ProjectExportAttemptResolver::liveForActor()->resolve();

        if ($attempt === null) {
            return null;
        }

        return ProjectExportAttemptData::from($attempt);
    }
}
