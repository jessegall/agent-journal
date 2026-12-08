<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Data\Contracts\ProjectReceipt;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What the project manager answered for one worktree operation: the operation and worktree echoed, the branch and base
 * commit the checkout has, its path inside the project, or the diagnostic why it could not be made.
 */
final class WorktreeReceiptData extends Data implements ProjectReceipt
{
    public function __construct(
        #[Ulid]
        public readonly string $operationId,
        #[Ulid]
        public readonly string $treeId,
        public readonly string|null $branch,
        public readonly string|null $baseCommit,
        public readonly string $relativePath,
        public readonly string|null $diagnostic,
        public readonly bool $isRemoved = false,
    ) {}

    /**
     * Whether this receipt answers the worktree's current operation.
     */
    public function replies(string $treeId, string $operationId): bool
    {
        return $this->treeId === $treeId && $this->operationId === $operationId;
    }
}
