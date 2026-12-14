<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Http\Requests\LinkedFolderRequest;
use Domain\Projects\Support\TransferApplier;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The packed files a linked machine chose to get, once they are ready; empty when every chosen file is deleted on the
 * journal, and not found for a transfer of another project or one not ready.
 */
final readonly class ShowProjectTransferFilesController
{
    public function __construct(private TransferApplier $applier) {}

    /**
     * The archive of the chosen files.
     */
    public function __invoke(LinkedFolderRequest $request, string $transfer): Response
    {
        $project = $request->project();

        $isReady = $project->hasTransfer($transfer) && $project->getTransfer($transfer)->isReady();

        if (! $isReady) {
            throw new NotFoundHttpException();
        }

        if (! $this->applier->hasPacked($transfer)) {
            return new Response('', 204);
        }

        $file = $this->applier->archiveOf($transfer);

        return new BinaryFileResponse($file, 200, [
            'Content-Type' => 'application/x-tar',
            'Cache-Control' => 'no-store',
        ]);
    }
}
