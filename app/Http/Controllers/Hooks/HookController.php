<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunEntrance;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Requests\HookStoreRequest;
use App\Mcp\ToolUseReader;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a running driver's hook relay posts each hook call: the run's token names the run, the call gets an id of the
 * journal's own and is recorded as the run's actor, and the answer comes back as the reply the relay plays. A tool of a
 * subagent the driver runs itself is the subagent's own, handled and recorded in its run. An allowed session start is
 * kept for the request with the exact reply it was sent, so what the agent was given can be shown. The session start of
 * a subagent is no start of the agent, and changes nothing.
 */
final readonly class HookController
{
    /**
     * The header the hook script names a call with, the same each time it sends that call again.
     */
    public const string KEY_HEADER = 'Journal-Hook-Key';

    public function __construct(
        private AccountProviderRegistry $providers,
        private CommandBus $commands,
        private PreparedStartRegistry $starts,
        private DisplayDelivery $delivery,
        private Dispatcher $events,
        private ToolUseReader $toolUses,
        private Settings $settings,
        private CallerResolver $callers,
        private RunEntrance $entrance,
    ) {}

    /**
     * Answers a hook call of the run that makes it.
     */
    public function __invoke(HookStoreRequest $request, string $provider): JsonResponse
    {
        return new JsonResponse($this->replyTo($request, $provider, ActAsDriverRun::runOf($request)));
    }

    /**
     * The reply to the hook call; one the hook script sent again, as after a lost reply, gets the reply it got.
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
            return $this->replyToStart($request, $hooks, $run, $call, $hookId);
        }

        $response = $this->callers->runOfHook($run, $call)
            ->map(fn (DriverRun $own): HookResponse => $this->responseIn($request, $own, $call))
            ->getOrCall(fn (): HookResponse => $this->responseToUnknown($run, $call));

        $reply = $this->shownReplyOf($hooks, $run, $call, $response, $hooks->replyOf($call, $response));

        if (! $response->isReadOnly) {
            return $reply;
        }

        // The hook script then looks for no changed files.
        return [
            ...$reply,
            'isReadOnly' => true,
        ];
    }

    /**
     * What the states of the run's actor answer the call, which the request acts as from here on.
     */
    private function responseIn(Request $request, DriverRun $run, HookCall $call): HookResponse
    {
        $this->entrance->enter($run);

        return $this->responseTo($request, $run, $call);
    }

    /**
     * The answer to a tool of a subagent without an agent, such as one that was deleted: it may start none. The refused
     * call is kept, so a request that names it is never taken for one of the agent itself.
     */
    private function responseToUnknown(DriverRun $run, HookCall $call): HookResponse
    {
        if (! $call->isOf(HookType::ToolRequested)) {
            return HookResponse::neutral();
        }

        $response = new HookResponse(HookDecision::Deny, new Some(__('core.hook_controller.unknown_subagent')));

        $this->commands->dispatch(new RecordHookCallCommand($run->id, $call, $response));

        return $response;
    }

    /**
     * The reply to a session start, which is admitted first and kept with the text it was sent.
     *
     * @param  Request  $request
     * @param  ProviderHookProtocol  $hooks
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @param  string  $hookId
     * @return array{stdout?: string, stderr?: string, exitCode: int}
     */
    private function replyToStart(
        Request $request,
        ProviderHookProtocol $hooks,
        DriverRun $run,
        HookCall $call,
        string $hookId,
    ): array {
        $origin = $run->origin();

        $this->starts->admit($origin, $hookId);

        $response = $this->responseTo($request, $run, $call);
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
     * What the states answer the call, which is recorded right after they decided.
     */
    private function responseTo(Request $request, DriverRun $run, HookCall $call): HookResponse
    {
        $sending = Option::fromValue($request->header(self::KEY_HEADER))
            ->map(static fn (string $key): HookRequest => HookRequest::of($key, $request->getContent()));

        return $this->commands->dispatch(new ReceiveHookCallCommand($run->id, $call, $sending));
    }

    /**
     * Keeps an allowed start with the exact text it was sent and says it was prepared; a refused start and
     * one sent again keep nothing, and a failure here never changes the reply.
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
        if ($response->isRepeated || $response->decision->isRefusal()) {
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
