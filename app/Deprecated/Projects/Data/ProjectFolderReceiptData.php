<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Projects\Data\ProjectFolderCapabilitiesData;

/**
 * What the project manager answered for one operation: the operation, generation and folder it echoes, the folder's
 * identity, the capabilities it probed and, when the folder cannot be used, why.
 *
 * @deprecated
 */
final class ProjectFolderReceiptData extends Data
{
    public function __construct(
        public readonly string $operationId,
        public readonly int $generation,
        public readonly string $folderId,
        public readonly string|null $identity,
        public readonly ProjectFolderCapabilitiesData $capabilities,
        public readonly string|null $diagnostic = null,
        public readonly string|null $writeDiagnostic = null,
        public readonly string|null $worktreeDiagnostic = null,
    ) {}

    /**
     * Whether the receipt answers exactly this operation of this folder's generation.
     */
    public function replies(string $folderId, string $operationId, int $generation): bool
    {
        return $this->folderId === $folderId
            && $this->operationId === $operationId
            && $this->generation === $generation;
    }
}
