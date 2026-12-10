<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Http\Responses\Sharing\SharingAssetManifest;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves a file of the public reader's build when its manifest lists it; any other path is not available.
 *
 * @deprecated
 */
final readonly class SharingAssetController
{
    public function __invoke(string $file, SharingAssetManifest $assets): BinaryFileResponse
    {
        return $assets->fileResponse($file);
    }
}
