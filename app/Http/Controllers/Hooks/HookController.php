<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\HookReply;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\HookId;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunEntrance;
use App\Engine\Sessions\SessionStartHandler;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Requests\HookStoreRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where a running driver's hook relay posts each hook call: the run's token names the run, the call gets an id of the
 * journal's own and is recorded as the run's actor, and the answer comes back as the reply the relay plays. A tool of a
 * child agent the driver runs itself is the child agent's own, handled and recorded in its run.
 */
final readonly class HookController
{
    /**
     * The header the hook script names a call with, the same each time it sends that call again.
     */
    public const string KEY_HEADER = 'Journal-Hook-Key';

    /**
     * The header that names the event of a call, by which the front door sees which part of the journal answers it.
     */
    public const string EVENT_HEADER = 'Journal-Hook-Event';

    /**
     * The most refused stops of one turn that show one line. A driver counts no stop as repeated once a tool was used, so
     * a later one shows the whole refusal, which needs no tool.
     */
    private const int SHORT_STOPS_LIMIT = 3;

    public function __construct(
        private AccountProviderRegistry $providers,
        private CommandBus $commands,
        private SessionStartHandler $starts,
        private ToolUseReader $toolUses,
        private Settings $settings,
        private CallerResolver $callers,
        private RunEntrance $entrance,
        private DriverRunStore $runs,
    ) {}

    /**
     * Answers a hook call of the run that makes it.
     */
    public function __invoke(HookStoreRequest $request, string $provider): JsonResponse
    {
        return new JsonResponse($this->replyTo($request, $provider, ActAsDriverRun::recordOf($request)));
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
        $reported = $hooks->callOf($request->json()->all(), $run->working_folder);
        $call = $this->toolUses->withToolUse($reported);

        if ($call->isNativeStart()) {
            return ['exitCode' => 0];
        }

        if ($call->isOf(HookType::SessionStarted)) {
            $started = $this->starts->replyTo($hooks, $run->origin(), $call, $this->sendingOf($request));

            return $this->shownReplyOf($hooks, $run, $started);
        }

        $call = $call->withHookId(HookId::next());

        $response = $this->callers->runOfHook($run, $call)
            ->map($this->responseIn($request, ?, $call))
            ->getOrCall(fn (): HookResponse => $this->responseToUnknown($run, $call));

        return $this->shownReplyOf($hooks, $run, HookReply::of($hooks, $call, $response));
    }

    /**
     * What the states of the run's actor answer the call, which the request acts as from here on.
     */
    private function responseIn(Request $request, DriverRun $run, HookCall $call): HookResponse
    {
        $this->entrance->enter($run);

        return $this->commands->dispatch(new ReceiveHookCallCommand($run->id, $call, $this->sendingOf($request)));
    }

    /**
     * The answer to a tool of a child agent without an agent, such as one that was deleted: it may start none. The
     * refused call is kept, so a request that names it is never taken for one of the agent itself.
     */
    private function responseToUnknown(DriverRun $run, HookCall $call): HookResponse
    {
        if (! $call->isOf(HookType::ToolRequested)) {
            return HookResponse::neutral();
        }

        $response = new HookResponse(HookDecision::Deny, new Some(__('core.hook_controller.unknown_started_agent')));

        $this->commands->dispatch(new RecordHookCallCommand($run->id, $call, $response));

        return $response;
    }

    /**
     * The reply as it is for a run without a terminal. In a terminal the developer setting shows the context lines, and
     * without it a refused stop shows one line.
     *
     * @param  ProviderHookProtocol  $hooks
     * @param  DriverRun  $run
     * @param  HookReply  $answered
     * @return array<string, bool|int|string>
     */
    private function shownReplyOf(ProviderHookProtocol $hooks, DriverRun $run, HookReply $answered): array
    {
        if (! $run->type->is(DriverRunType::Terminal)) {
            return $answered->reply->toArray();
        }

        if ($this->settings->switchOf(ProviderHookProtocol::SHOW_CONTEXT)) {
            return $hooks->withShownContext($answered->reply, $answered->call, $answered->response)->toArray();
        }

        if ($this->isShortStop($run, $answered)) {
            return $hooks->shortStopOf($answered->call, __('core.hook_controller.short_stop'))->toArray();
        }

        return $answered->reply->toArray();
    }

    /**
     * Whether the answer refuses a stop, one of the first of its turn.
     */
    private function isShortStop(DriverRun $run, HookReply $answered): bool
    {
        return $answered->call->isOf(HookType::StopRequested)
            && $answered->response->decision->is(HookDecision::Deny)
            && $this->runs->refusedStopCount($run->origin()) <= self::SHORT_STOPS_LIMIT;
    }

    /**
     * The name the hook script gives the call each time it sends it; none for a call without one.
     *
     * @param  Request  $request
     * @return Option<HookRequest>
     */
    private function sendingOf(Request $request): Option
    {
        return Option::fromValue($request->header(self::KEY_HEADER))
            ->map(static fn (string $key): HookRequest => HookRequest::of($key, $request->getContent()));
    }
}
