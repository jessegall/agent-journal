<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Setups\SetupRequest;
use App\Deprecated\Projects\Data\ProjectExportAttemptData;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder request the viewer's run waits on, as the page follows it; none before its command is shown.
 *
 * @extends PageDataResolver<ProjectExportAttemptData|null>
 */
#[Scoped]
final class AwaitedAttemptDataResolver extends PageDataResolver
{
    public function __construct(private readonly SetupRequest $request) {}

    protected function resolveValue(): ProjectExportAttemptData|null
    {
        $run = SetupRunResolver::one($this->request->runId())->resolve();

        if ($run->wait_id === null) {
            return null;
        }

        $found = ProjectExportAttemptResolver::option($run->wait_id)->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $attempt = $found->get();

        return ProjectExportAttemptData::from($attempt);
    }
}
