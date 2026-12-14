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

        $this->applier->stage($transfer, $request->paths(), $request->archive());

        $data = ApplyProjectTransferData::from([
            'machineListDigest' => $request->digest(),
            'paths' => $request->paths(),
            'isSeparateCopy' => $request->isSeparateCopy(),
        ]);

        $this->commands->dispatch(new ApplyProjectTransferCommand($project->id, $transfer, $data));

        return new Response(self::SENDING, 202, ['Content-Type' => 'text/plain']);
    }
}
