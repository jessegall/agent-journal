<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Commands\ReceiveBundlePart\ReceiveBundlePartCommand;
use Domain\Projects\Http\Requests\UploadBundlePartRequest;
use Illuminate\Http\Response;

/**
 * Receives a checked part of a branch bundle from its assigned source.
 */
final readonly class UploadBundlePartController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Gives a receipt only for the part of the reserved bundle from its active source.
     */
    public function __invoke(UploadBundlePartRequest $request): Response
    {
        $bundle = $request->bundle();
        $run = ActAsDriverRun::runOf($request);
        $part = $request->partNumber();
        $manifest = $request->manifest();
        $digest = (string) $request->header('X-Journal-Sha256');

        $command = new ReceiveBundlePartCommand(
            $bundle->project_id,
            $bundle->id,
            $run->id,
            $manifest,
            $part,
            $digest,
            $request->getContent(),
        );

        $received = $this->commands->dispatch($command);
        $status = $received ? Response::HTTP_NO_CONTENT : Response::HTTP_CONFLICT;

        return new Response(status: $status);
    }
}
