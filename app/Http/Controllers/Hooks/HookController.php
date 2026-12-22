<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsDriverRun;
use App\Mcp\ToolUseReader;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a running driver's hook relay posts each hook call: the run's token names the run, the call gets an id of the
 * journal's own and is recorded as the run's actor, and the answer comes back as the reply the relay plays. An allowed
 * session start is kept for the request with the exact reply it was sent, so what the agent was given can be shown. The
 * start of a subagent the driver runs itself is no start of the agent, and changes nothing.
 */
final readonly class HookController
{
    /**
     * The header the hook script names a call with, the same each time it sends that call again.
     */
    public const string KEY_HEADER = 'Journal-Hook-Key';

    /**
     * How long a call sent again waits for the first to be answered, as long as the driver waits for a hook.
     */
    private const int REPLY_WAIT_SECONDS = 600;

    /**
     * How long the reply of a named call is kept for a call sent again.
     */
    private const int REPLY_KEPT_SECONDS = 900;

    public function __construct(
        private AccountProviderRegistry $providers,
        private CommandBus $commands,
        private PreparedStartRegistry $starts,
        private DisplayDelivery $delivery,
        private Dispatcher $events,
        private ToolUseReader $toolUses,
        private Settings $settings,
        private CacheManager $cache,
    ) {}

    /**
     * Answers a hook call of the run that makes it.
     */
    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);

        foreach (Option::fromValue($request->header(self::KEY_HEADER)) as $key) {
            return $this->onceFor($run, (string) $key, fn (): array => $this->replyTo($request, $provider, $run));
        }

        return new JsonResponse($this->replyTo($request, $provider, $run));
    }

    /**
     * The reply to a call the hook script named with a key: the call is answered once, and a call sent again with the
     * same key, as after a lost reply, gets that first reply without being answered again.
     *
     * @param  DriverRun  $run
     * @param  string  $key
     * @param  Closure(): array<string, mixed>  $answer
     * @return JsonResponse
     */
    private function onceFor(DriverRun $run, string $key, Closure $answer): JsonResponse
    {
        $replyKey = "hook-reply:{$run->id}:{$key}";
        $lock = $this->cache->lock("{$replyKey}:lock", self::REPLY_WAIT_SECONDS);

        return $lock->block(self::REPLY_WAIT_SECONDS, function () use ($replyKey, $answer): JsonResponse {
            $reply = $this->cache->get($replyKey);

            if (! is_array($reply)) {
                $reply = $answer();

                $this->cache->put($replyKey, $reply, self::REPLY_KEPT_SECONDS);
            }

            return new JsonResponse($reply);
        });
    }

    /**
     * Answers a hook call of the run that makes it.
     *
     * @param  Request  $request
     * @param  string  $provider
     * @param  DriverRun  $run
     * @return array<string, mixed>
     */
    private function replyTo(Request $request, string $provider, DriverRun $run): array
    {
        $hooks = $this->providers->hooksFor($provider)->getOrThrow(new NotFoundHttpException());
        $hookId = (string) Str::ulid();
        $reported = $hooks->callOf($request->json()->all(), $run->working_folder);
        $call = $this->toolUses->withToolUse($reported)->withHookId($hookId);

        if ($call->isSubagentStart()) {
            return ['exitCode' => 0];
        }

        if ($call->isOf(HookType::SessionStarted)) {
            return $this->replyToStart($hooks, $run, $call, $hookId);
        }

        $response = $this->responseTo($run, $call);

        return $this->shownReplyOf($hooks, $run, $call, $response, $hooks->replyOf($call, $response));
    }

    /**
     * The reply to a session start, which is admitted first and kept with the text it was sent.
     *
     * @param  ProviderHookProtocol  $hooks
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @param  string  $hookId
     * @return array{stdout?: string, stderr?: string, exitCode: int}
     */
    private function replyToStart(ProviderHookProtocol $hooks, DriverRun $run, HookCall $call, string $hookId): array
    {
        $origin = $run->origin();

        $this->starts->admit($origin, $hookId);

        $response = $this->responseTo($run, $call);
        $reply = $hooks->replyOf($call, $response);
        $stdout = Option::fromValue($reply['stdout'] ?? null);

        $this->prepareStart($origin, $hookId, $call, $response, $stdout);

        return $this->shownReplyOf($hooks, $run, $call, $response, $reply);
    }

    /**
     * The reply as it is, or, for a terminal while the developer setting is on, with the context lines shown there.
     *
     * @param  ProviderHookProtocol  $hooks
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @param  array{stdout?: string, stderr?: string, exitCode: int}  $reply
     * @return array{stdout?: string, stderr?: string, exitCode: int}
     */
    private function shownReplyOf(
        ProviderHookProtocol $hooks,
        DriverRun $run,
        HookCall $call,
        HookResponse $response,
        array $reply,
    ): array {
        if (
            ! $run->type->is(DriverRunType::Terminal)
            || ! $this->settings->switchOf(ProviderHookProtocol::SHOW_CONTEXT)
        ) {
            return $reply;
        }

        return $hooks->withShownContext($reply, $call, $response);
    }

    /**
     * What the states answer the call, recorded with the call in one go.
     */
    private function responseTo(DriverRun $run, HookCall $call): HookResponse
    {
        return $this->commands->dispatch(new ReceiveHookCallCommand($run->id, $call));
    }

    /**
     * Keeps an allowed start with the exact text it was sent and says it was prepared; a refused start keeps nothing,
     * and a failure here never changes the reply.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @param  Option<string>  $stdout
     * @return void
     */
    private function prepareStart(
        RunOrigin $origin,
        string $hookId,
        HookCall $call,
        HookResponse $response,
        Option $stdout = new None(),
    ): void {
        if ($response->decision->isRefusal()) {
            $this->starts->forget($hookId);

            return;
        }

        $this->delivery->attempt(
            SessionReplyPrepared::class,
            fn () => $this->announceStart($origin, $hookId, $call, $stdout),
        );
    }

    /**
     * Keeps the start for the rest of the request while its event is sent, and lets go of it after.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  HookCall  $call
     * @param  Option<string>  $stdout
     * @return void
     */
    private function announceStart(
        RunOrigin $origin,
        string $hookId,
        HookCall $call,
        Option $stdout = new None(),
    ): void {
        try {
            $this->starts->keep($origin, $hookId, $call->isAfterCompaction(), $stdout);

            $this->events->dispatch(new SessionReplyPrepared($origin, $hookId));
        } finally {
            $this->starts->forget($hookId);
        }
    }
}
