<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * One binary part and the size and digests agreed for the upload.
 */
#[Scoped]
final class UploadBundlePartRequest extends ProjectBundleRequest
{
    /**
     * The size and digest sent for the complete file.
     */
    public function manifest(): BundleManifestData
    {
        return BundleManifestData::validateAndCreate([
            'bytes' => $this->header('X-Journal-Size'),
            'digest' => $this->header('X-Journal-Bundle-Sha256'),
        ]);
    }

    /**
     * The part number of this request.
     */
    public function partNumber(): int
    {
        return (int) $this->route('part');
    }

    /**
     * Whether this run may send the bundle.
     */
    #[Override]
    protected function isAssigned(ProjectBundle $bundle, string $runId): bool
    {
        return $bundle->source_run_id === $runId;
    }
}
