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

    public function cloneInto(ProjectCloneRequest $request): string;

    public function cloneResult(string $operationId, string $runId): ProjectCloneReceiptData;
}
