<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Http\Requests\ReadBundlePartRequest;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Http\Response;

/**
 * Sends one range of a prepared bundle with its digest.
 */
final readonly class ReadBundlePartController
{
    public function __construct(private BundleFiles $files) {}

    /**
     * Returns only the requested range to the run allowed to get this bundle.
     */
    public function __invoke(ReadBundlePartRequest $request): Response
    {
        $bundle = $request->bundle();
        $folder = $this->files->openFolder($bundle->project_id, $bundle->id);
        $number = $request->partNumber();

        foreach ($bundle->manifest as $manifest) {
            foreach ($this->files->part($folder, $manifest, $number) as $bytes) {
                return new Response($bytes, headers: [
                    'Content-Type' => 'application/octet-stream',
                    'X-Journal-Sha256' => hash('sha256', $bytes),
                ]);
            }
        }

        abort(404);
    }
}
