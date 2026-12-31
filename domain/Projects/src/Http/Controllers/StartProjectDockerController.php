<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Http\Requests\StartProjectDockerRequest;
use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Jobs\StartProjectDocker;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\DockerStartNotes;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\JsonResponse;

/**
 * Has the Docker of a project started for the container of the agent that first uses it.
 */
final readonly class StartProjectDockerController
{
    public function __construct(private Dispatcher $jobs, private DockerStartNotes $notes) {}

    /**
     * Queues the start, and gives the words for a command that waits for it in vain: why it is not there yet, as far as
     * the journal knows when asked.
     */
    public function __invoke(StartProjectDockerRequest $request): JsonResponse
    {
        $actorId = ActAsDriverRun::runOf($request)->actorId;

        $reason = new None();

        foreach (ProjectCheckout::query()->activeOf($actorId)->option() as $checkout) {
            $reason = $this->notes->of($checkout->project_id);

            $this->notes->waits($checkout->project_id);
        }

        $this->jobs->dispatch(new StartProjectDocker($actorId, $request->container()));
        $this->jobs->dispatch(new MeasureDockerDisk());

        $message = self::notStartedPrompt($reason);

        return new JsonResponse(['message' => $message], JsonResponse::HTTP_ACCEPTED);
    }

    /**
     * The words the Docker client of the agent prints when the Docker of its project does not come.
     *
     * @param  Option<string>  $reason
     * @return string
     */
    private static function notStartedPrompt(Option $reason = new None()): string
    {
        $words = $reason->getOrElse(__('projects.prompts.docker_start_unanswered'));

        return __('projects.prompts.docker_not_started', ['reason' => $words]);
    }
}
