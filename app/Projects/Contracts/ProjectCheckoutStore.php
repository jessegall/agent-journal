<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Dtos\Support\ProjectCloneRequest;

/**
 * What the domains use of the project folders the journal manages itself: whether the agent daemon holds one yet, and
 * cloning a repository into it through the folder manager.
 */
interface ProjectCheckoutStore
{
    /**
     * Whether the checkout is bound to a project.
     */
    public function isBound(string $exportId): bool;

    /**
     * Starts cloning the repository into the project folder and answers the id of the run that clones it.
     */
    public function cloneInto(ProjectCloneRequest $request): string;

    /**
     * How the clone run of the operation ended, or where it stands.
     */
    public function cloneResult(string $operationId, string $runId): ProjectCloneReceiptData;
}
