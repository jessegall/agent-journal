<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Http\Requests\ApplyProjectTransferRequest;
use Domain\Projects\Support\TransferFiles;
use Illuminate\Http\Response;

/**
 * Keeps the files a linked machine sends for a transfer and starts writing them into a copy of the project's files; a
 * transfer of another project is not found.
 */
final readonly class ApplyProjectTransferController
{
    private const string SENDING = "status=sending\n";

    public function __construct(private CommandBus $commands, private TransferFiles $files) {}

    /**
     * Answers the script that the files are being written.
     */
    public function __invoke(ApplyProjectTransferRequest $request, string $transfer): Response
    {
        $record = $request->transfer($transfer);
        $data = $this->stagedChoiceOf($request, $record->id);

        $this->commands->dispatch(new ApplyProjectTransferCommand($record->project_id, $record->id, $data));

        return new Response(self::SENDING, 202, ['Content-Type' => 'text/plain']);
    }

    /**
     * Keeps what the machine sent where the agents' Docker reads it, and gives the choice it makes.
     */
    private function stagedChoiceOf(ApplyProjectTransferRequest $request, string $transfer): ApplyProjectTransferData
    {
        $history = $request->history();

        $this->files->stage($transfer, $request->paths(), $request->archive());

        foreach ($history as $bundle) {
            $this->files->stageHistory($transfer, $bundle);
        }

        return ApplyProjectTransferData::new(
            $request->digest(),
            $request->paths(),
            $request->isSeparateCopy(),
            $history->isDefined(),
        );
    }
}
