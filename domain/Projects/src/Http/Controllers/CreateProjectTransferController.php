<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Http\Requests\CreateProjectTransferRequest;
use Illuminate\Http\Response;

/**
 * Starts a transfer from the file list a linked machine sends, and answers its script with the transfer to ask about.
 */
final readonly class CreateProjectTransferController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The new transfer, one value a line.
     */
    public function __invoke(CreateProjectTransferRequest $request): Response
    {
        $project = $request->project();

        $data = CreateProjectTransferData::from([
            'direction' => $request->direction(),
            'machineList' => $request->fileList(),
        ]);

        $transfer = $this->commands->dispatch(new CreateProjectTransferCommand($project->id, $data));

        return new Response("transfer={$transfer->id}\n", 202, ['Content-Type' => 'text/plain']);
    }
}
