<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Commands\PublishProjectBundle\PublishProjectBundleCommand;
use Domain\Projects\Http\Requests\PublishProjectBundleRequest;
use Illuminate\Http\Response;

/**
 * Receives the destination's receipt for a returned branch.
 */
final readonly class PublishProjectBundleController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Confirms when the reported commit matches the returned branch.
     */
    public function __invoke(PublishProjectBundleRequest $request): Response
    {
        $bundle = $request->bundle();
        $run = ActAsDriverRun::runOf($request);

        $command = new PublishProjectBundleCommand(
            $bundle->project_id,
            $bundle->id,
            $run->id,
            $request->commit(),
            $request->digest(),
        );

        $published = $this->commands->dispatch($command);
        $status = $published ? Response::HTTP_NO_CONTENT : Response::HTTP_CONFLICT;

        return new Response(status: $status);
    }
}
