<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\ProjectBundleFilters;
use Domain\Terminals\Http\Requests\OpenMachineSnapshotRequest;
use Domain\Terminals\Models\MachineAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Reserves an upload for the current machine copy, with no supplied project or run id.
 */
final readonly class OpenMachineSnapshotController
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The branch and bundle that accept this run's snapshot.
     */
    public function __invoke(OpenMachineSnapshotRequest $request): JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);
        $machine = MachineAgent::query()->forRun($run->id)->firstOrFail();
        $branch = 'journal/snapshot-'.strtolower((string) Str::ulid());

        $bundle = $this->projects->openBundle(
            $machine->project_id,
            $run->id,
            $run->id,
            $branch,
            BundleSource::Snapshot,
        );

        $payload = [
            'projectId' => $bundle->projectId,
            'bundleId' => $bundle->id,
            'branch' => $bundle->branch,
        ];

        foreach ($bundle->knownCommit as $commit) {
            $payload['knownCommit'] = $commit;
        }

        foreach ($bundle->extrasBundleId as $bundleId) {
            $filters = ProjectBundleFilters::forProject($bundle->projectId)->only($bundleId);
            $extras = $this->projects->findBundles($filters)->firstOrFail();

            $payload['extras'] = [
                'bundleId' => $extras->id,
                'paths' => $extras->privatePaths,
            ];
        }

        return new JsonResponse($payload);
    }
}
