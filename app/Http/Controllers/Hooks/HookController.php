<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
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
        private DriverRegistry $drivers,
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

        $call = $hooks->callOf($request->json()->all());
        $this->record($run, $call);
        $answer = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        return new JsonResponse($hooks->replyOf($call, $answer));
    }

    /**
     * Records the hook call under its run, with the files it reports changed, as the run's driver's watcher reads them.
     */
    private function record(DriverRun $run, HookCall $call): void
    {
        $this->commands->dispatch(new RecordHookCallCommand($run->actor_id, $run->id, $call));

        $watcher = $this->drivers->fileWatcherFor($run->driver);
        $changes = $watcher->map(static fn (FileWatcher $found): array => $found->changesOf($call))->getOrElse([]);

        if ($changes !== []) {
            $data = RecordFileChangesData::from(['changes' => $changes]);
            $this->commands->dispatch(new RecordFileChangesCommand($run->actor_id, $run->id, $data));
        }
    }
}
