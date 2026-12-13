<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookRefusal\RecordHookRefusalCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a running program's hook relay posts each hook call: the run's token names the run, the call is recorded as
 * the run's actor, and the answer comes back as the reply the relay plays.
 */
final readonly class HookController
{
    public function __construct(
        private ProviderHooksRegistry $providers,
        private CommandBus $commands,
    ) {}

    /**
     * Answers a hook call of the run that makes it.
     */
    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $hooks = $this->providers->hooksFor($provider)->getOrThrow(new NotFoundHttpException());
        $run = ActAsDriverRun::runOf($request);
        $call = $hooks->callOf($request->json()->all(), $run->working_folder);
        $response = $this->responseTo($run, $call);

        return new JsonResponse($hooks->replyOf($call, $response));
    }

    /**
     * What the states of the run's agent answer to the hook call, recorded under its run with why it was refused.
     */
    private function responseTo(DriverRun $run, HookCall $call): HookResponse
    {
        $recorded = $this->record($run, $call);
        $response = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        $this->recordRefusal($recorded, $run, $response);

        return $response;
    }

    /**
     * Records the hook call under its run.
     */
    private function record(DriverRun $run, HookCall $call): DriverRunHookCallResource
    {
        return $this->commands->dispatch(new RecordHookCallCommand($run->id, $call));
    }

    /**
     * Records on the hook call why the journal refused it, when it did.
     */
    private function recordRefusal(DriverRunHookCallResource $recorded, DriverRun $run, HookResponse $response): void
    {
        foreach ($response->refusal() as $reason) {
            $this->commands->dispatch(new RecordHookRefusalCommand($run->id, $recorded->id, $reason));
        }
    }
}
