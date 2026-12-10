<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Drivers\Claude\Hooks as ClaudeHooks;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\ProviderHooks;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Contracts\Container\Container;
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
    /**
     * Each provider's hooks, by the word its relay names it with.
     */
    private const array PROVIDERS = [
        ClaudeHooks::PROVIDER => ClaudeHooks::class,
    ];

    public function __construct(private Container $container, private CommandBus $commands) {}

    public function __invoke(Request $request, string $provider): JsonResponse|Response
    {
        $class = self::PROVIDERS[$provider] ?? throw new NotFoundHttpException();
        $run = DriverRun::query()->withToken((string) $request->bearerToken())->first();

        if ($run === null) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        /**

         * @var ProviderHooks $hooks

         */
        $hooks = $this->container->make($class);
        $call = $hooks->callOf($request->json()->all());
        $this->commands->dispatch(new RecordHookCallCommand($run->actor_id, $run->id, $call));
        $answer = new HookAnswer(HookDecision::Neutral, '');

        return new JsonResponse($hooks->replyOf($call, $answer));
    }
}
