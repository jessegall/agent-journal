<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Http\Requests\PlacedFilesRequest;
use Illuminate\Http\Response;

/**
 * Keeps that the files a linked machine got arrived; a transfer of another project is not found.
 */
final readonly class CompleteProjectTransferController
{
    private const string COMPLETED = "status=completed\n";

    public function __construct(private CommandBus $commands) {}

    /**
     * Answers the script that the transfer is done.
     */
    public function __invoke(PlacedFilesRequest $request, string $transfer): Response
    {
        $record = $request->transfer($transfer);
        $leftPaths = $request->leftPaths();
        $data = UpdateProjectTransferData::placed($leftPaths);

        $this->commands->dispatch(new UpdateProjectTransferCommand($record->project_id, $record->id, $data));

        return new Response(self::COMPLETED, 200, ['Content-Type' => 'text/plain']);
    }
}
