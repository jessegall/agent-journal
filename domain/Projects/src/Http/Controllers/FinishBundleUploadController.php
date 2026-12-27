<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Commands\FinishBundleUpload\FinishBundleUploadCommand;
use Domain\Projects\Http\Requests\FinishBundleUploadRequest;
use Illuminate\Http\Response;

/**
 * Starts verifying a branch upload for its own source.
 */
final readonly class FinishBundleUploadController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Confirms that the server will check the bundle before handing it to the destination.
     */
    public function __invoke(FinishBundleUploadRequest $request): Response
    {
        $bundle = $request->bundle();
        $run = ActAsDriverRun::runOf($request);

        $command = new FinishBundleUploadCommand(
            $bundle->project_id,
            $bundle->id,
            $run->id,
            $request->isRefused(),
            $request->reuse(),
        );

        $queued = $this->commands->dispatch($command);
        $status = $queued ? Response::HTTP_ACCEPTED : Response::HTTP_CONFLICT;

        return new Response(status: $status);
    }
}
