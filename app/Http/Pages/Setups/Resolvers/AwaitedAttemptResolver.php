<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Setups\SetupRequest;
use App\Projects\Data\ProjectExportAttemptData;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Resolvers\Setups\SetupRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder request the viewer's run waits on, as the page follows it; none before its command is shown.
 *
 * @extends PageDataResolver<ProjectExportAttemptData|null>
 */
#[Scoped]
final class AwaitedAttemptResolver extends PageDataResolver
{
    public function __construct(private readonly SetupRequest $request) {}

    protected function resolveValue(): ProjectExportAttemptData|null
    {
        $run = SetupRunResolver::ofOwner($this->request->runId())->resolve();

        if ($run->wait_id === null) {
            return null;
        }

        $found = ProjectExportAttemptResolver::ofActor($run->wait_id)->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $attempt = $found->get();

        return ProjectExportAttemptData::from($attempt);
    }
}
