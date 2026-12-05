<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Setups\SetupRequest;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Models\ProjectExportAttempt;
use App\Setups\Models\SetupRun;
use Spatie\LaravelData\Optional;

/**
 * The folder request the viewer's run waits on, as the page follows it; none before its command is shown.
 *
 * @extends Resolver<ProjectExportAttemptData|Optional>
 */
final class AwaitedAttemptResolver extends Resolver
{
    public function __construct(private readonly SetupRequest $request) {}

    public function resolve(): ProjectExportAttemptData|Optional
    {
        $run = SetupRun::findOfOwner($this->request->runId());

        if ($run->wait_id === null) {
            return Optional::create();
        }

        $attempt = ProjectExportAttempt::findOfActor($run->wait_id);

        if ($attempt === null) {
            return Optional::create();
        }

        return ProjectExportAttemptData::from($attempt);
    }
}
