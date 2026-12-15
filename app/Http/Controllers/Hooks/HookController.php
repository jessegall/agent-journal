<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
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
     * What the states answer the call, recorded with the call in one go.
     */
    private function responseTo(DriverRun $run, HookCall $call): HookResponse
    {
        $response = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        $this->commands->dispatch(new RecordHookCallCommand($run->id, $call, $response));

        return $response;
    }
}
