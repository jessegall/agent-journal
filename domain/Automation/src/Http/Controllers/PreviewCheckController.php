<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Http\Requests\PreviewCheckRequest;
use Domain\Automation\Jobs\PreviewCheck;
use Domain\Automation\Support\CheckExecutions;
use Domain\Automation\Support\CheckRunnerRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Tries a check from the editor without running an automation action.
 */
final readonly class PreviewCheckController
{
    public function __construct(
        private CurrentActor $current,
        private CheckRunnerRegistry $checks,
        private CheckExecutions $executions,
        private Dispatcher $jobs,
    ) {}

    /**
     * Accepts the preview for a worker and leaves its result to the requesting browser.
     */
    public function __invoke(PreviewCheckRequest $request): JsonResponse
    {
        $trigger = $request->trigger();
        $actor = $this->current->actor();

        if (! $this->checks->allows($actor, $trigger)) {
            throw new AuthorizationException();
        }

        $trial = $request->string('trial')->toString();
        $place = $request->string('place')->toString();

        foreach ($this->executions->reserve($trigger) as $attempt) {
            $job = new PreviewCheck($trial, $actor->actorId(), $place, $trigger, $attempt);

            try {
                $this->jobs->dispatch($job);
            } catch (Throwable $failure) {
                $this->executions->finish($trigger, $attempt);

                throw $failure;
            }

            return response()->json(['trial' => $trial], 202);
        }

        return response()->json([
            'trial' => $trial,
            'result' => CheckResultData::alreadyRunning(),
        ]);
    }
}
