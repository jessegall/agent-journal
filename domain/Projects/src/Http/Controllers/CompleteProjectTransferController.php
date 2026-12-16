<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Http\Requests\PlacedFilesRequest;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps that the files a linked machine got arrived; a transfer of another project is not found.
 */
final readonly class CompleteProjectTransferController
{
    /**
     * The completed.
     */
    private const string COMPLETED = "status=completed\n";

    public function __construct(private CommandBus $commands) {}

    /**
     * Answers the script that the transfer is done.
     */
    public function __invoke(PlacedFilesRequest $request, string $transfer): Response
    {
        $project = $request->project();

        if (! $project->hasTransfer($transfer)) {
            throw new NotFoundHttpException();
        }

        $leftPaths = $request->leftPaths();
        $data = UpdateProjectTransferData::placed($leftPaths);

        $this->commands->dispatch(new UpdateProjectTransferCommand($project->id, $transfer, $data));

        return new Response(self::COMPLETED, 200, ['Content-Type' => 'text/plain']);
    }
}
