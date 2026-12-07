<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Projects\Contracts\ProjectCheckoutStore as ProjectCheckoutsContract;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Dtos\Support\ProjectCloneRequest;
use App\Projects\Project\Routines\ProjectCommandService;

/**
 * The managed project folders as the agent daemon holds them, and clones into them run by the folder manager.
 */
final readonly class ProjectCheckoutStore implements ProjectCheckoutsContract
{
    public function __construct(
        private ProjectExportCatalogue $exports,
        private ProjectCommandService $commands,
    ) {}

    public function isBound(string $exportId): bool
    {
        return $this->exports->find($exportId)->isDefined();
    }

    public function cloneInto(ProjectCloneRequest $request): string
    {
        return $this->commands->cloneInto($request);
    }

    public function cloneResult(string $operationId, string $runId): ProjectCloneReceiptData
    {
        return $this->commands->cloneResult($operationId, $runId);
    }
}
