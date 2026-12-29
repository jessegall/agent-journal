<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Http\Requests\StartProjectDockerRequest;
use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Jobs\StartProjectDocker;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\JsonResponse;

/**
 * Has the Docker of a project started for the container of the agent that first uses it.
 */
final readonly class StartProjectDockerController
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Queues the start, and gives the words for a command that waits for it in vain.
     */
    public function __invoke(StartProjectDockerRequest $request): JsonResponse
    {
        $actorId = ActAsDriverRun::runOf($request)->actorId;

        $this->jobs->dispatch(new StartProjectDocker($actorId, $request->container()));
        $this->jobs->dispatch(new MeasureDockerDisk());

        return new JsonResponse(['message' => self::notStartedPrompt()], JsonResponse::HTTP_ACCEPTED);
    }

    /**
     * The words the Docker client of the agent prints when the Docker of its project does not come.
     */
    private static function notStartedPrompt(): string
    {
        return __('projects.prompts.docker_not_started');
    }
}
