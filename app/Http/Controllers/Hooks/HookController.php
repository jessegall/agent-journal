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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a running program's hook relay posts each hook call: the run's token names the run, the call is recorded as
 * the run's actor, and the answer comes back as the reply the relay plays.
 */
final readonly class HookController
{
    private const string HOOK_PATHS = 'hooks/*';

    public function __construct(
        private ProviderHooksRegistry $providers,
        private CommandBus $commands,
    ) {}

    /**
     * Whether a request is a hook call, whose payload the app reads exactly as sent, never trimmed.
     */
    public static function isHookCall(Request $request): bool
    {
        return $request->is(self::HOOK_PATHS);
    }

    /**
     * Answers a hook call of a driver run, refusing a call without a valid token.
     */
    public function __invoke(Request $request, string $provider): JsonResponse|Response
    {
        $hooks = $this->providers->hooksFor($provider)->getOrThrow(new NotFoundHttpException());
        $run = DriverRun::query()->withToken((string) $request->bearerToken())->first();

        if ($run === null) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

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
