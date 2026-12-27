<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads a specific part of an available bundle.
 */
#[Scoped]
final class ReadBundlePartRequest extends ProjectBundleRequest
{
    /**
     * The part number of this request.
     */
    public function partNumber(): int
    {
        return (int) $this->route('part');
    }

    /**
     * Whether this run may read the checked bundle.
     */
    #[Override]
    protected function isAssigned(ProjectBundle $bundle, string $runId): bool
    {
        return $bundle->reader_run_id === $runId && $bundle->status->is(BundleStatus::Ready);
    }
}
