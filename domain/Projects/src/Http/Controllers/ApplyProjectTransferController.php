<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Http\Requests\ApplyProjectTransferRequest;
use Domain\Projects\Support\TransferApplier;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps the files a linked machine sends for a transfer and starts writing them into a copy of the project's files; a
 * transfer of another project is not found.
 */
final readonly class ApplyProjectTransferController
{
    /**
     * The sending.
     */
    private const string SENDING = "status=sending\n";

    public function __construct(private CommandBus $commands, private TransferApplier $applier) {}

    /**
     * Answers the script that the files are being written.
     */
    public function __invoke(ApplyProjectTransferRequest $request, string $transfer): Response
    {
        $project = $request->project();

        if (! $project->hasTransfer($transfer)) {
            throw new NotFoundHttpException();
        }

        $data = $this->stagedChoiceOf($request, $transfer);

        $this->commands->dispatch(new ApplyProjectTransferCommand($project->id, $transfer, $data));

        return new Response(self::SENDING, 202, ['Content-Type' => 'text/plain']);
    }

    /**
     * Keeps what the machine sent where the agents' Docker reads it, and gives the choice it makes.
     */
    private function stagedChoiceOf(ApplyProjectTransferRequest $request, string $transfer): ApplyProjectTransferData
    {
        $history = $request->history();

        $this->applier->stage($transfer, $request->paths(), $request->archive());

        foreach ($history as $bundle) {
            $this->applier->stageHistory($transfer, $bundle);
        }

        return ApplyProjectTransferData::from([
            'machineListDigest' => $request->digest(),
            'paths' => $request->paths(),
            'isSeparateCopy' => $request->isSeparateCopy(),
            'includesHistory' => $history->isDefined(),
        ]);
    }
}
