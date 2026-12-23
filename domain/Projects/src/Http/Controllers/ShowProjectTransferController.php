<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Http\Requests\ProjectTransferShowRequest;
use Domain\Projects\Models\ProjectTransfer;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a transfer of the linked machine's project stands, with its preview once made, one entry a line; a transfer
 * of another project is not found.
 */
final readonly class ShowProjectTransferController
{
    /**
     * The transfer's status and preview.
     */
    public function __invoke(ProjectTransferShowRequest $request, string $transfer): Response
    {
        $project = $request->project();

        if (! $project->hasTransfer($transfer)) {
            throw new NotFoundHttpException();
        }

        $lines = self::linesOf($project->getTransfer($transfer));
        $body = implode("\n", $lines)."\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * The status, then each change of the preview with its direction, each file neither side can send, and once the files
     * to get are ready each chosen path as the machine had it.
     *
     * @param  ProjectTransfer  $transfer
     * @return list<string>
     */
    private static function linesOf(ProjectTransfer $transfer): array
    {
        $lines = ['status='.$transfer->status->value];

        foreach ($transfer->preview as $preview) {
            array_push($lines, ...$preview->printedLines());
        }

        if ($transfer->status->is(ProjectTransferStatus::Previewed)) {
            $chosen = array_map(static fn (string $path): string => "chosen\t{$path}", $transfer->chosenPaths());

            array_push($lines, ...$chosen);
        }

        if ($transfer->status->is(ProjectTransferStatus::Ready)) {
            array_push($lines, ...$transfer->expectedLines());
        }

        return $lines;
    }
}
