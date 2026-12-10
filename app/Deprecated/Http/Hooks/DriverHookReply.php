<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Hooks;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Deprecated\Drivers\Contracts\DriverAdapter;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\Http\Requests\Hooks\HookRequest;
use App\Deprecated\Http\Resolvers\Hooks\HookAdapterResolver;
use App\Deprecated\States\Contracts\ScriptMomentRunner;
use App\Deprecated\States\StackAccess;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;
use App\Deprecated\Http\Hooks\AgentStateMachine;

/**
 * The reply to one hook call of a driver: a call from the driver's own subagents is refused, every other call walks
 * the calling agent's stack, and a call that does not walk it still reaches the scripts that wait on the moment.
 * It holds the calling agent, so it is made for each request.
 *
 * @deprecated
 */
final readonly class DriverHookReply
{
    public function __construct(
        private HookRequest $request,
        private HookAdapterResolver $adapters,
        private StackAccess $access,
        private AgentStateMachine $machine,
        private ScriptMomentRunner $scripts,
        private StackOperationDeadline $deadline,
        private AgentTextRenderer $texts,
    ) {}

    public function reply(): DriverReply
    {
        $adapter = $this->adapters->resolve();
        $hookInput = $this->request->toData();

        if ($this->isNativeChildCall($hookInput, $adapter)) {
            $reason = $this->texts->render('core.drivers.driver_subagents');

            return DriverReplyShape::denyTool($reason, []);
        }

        return $this->replyToHook($adapter, $hookInput);
    }

    private function replyToHook(DriverAdapter $adapter, HookPayload $hookInput): DriverReply
    {
        $identity = $this->access->hookIdentity();
        $observation = NativeHookObservation::fromPayload($this->request->driver(), $identity, $hookInput);
        $call = $adapter->callFor($hookInput, $identity);
        $capabilities = $adapter->capabilities();

        $reply = $call->replyWith(
            fn (HookInput $input, Closure $render) => $this->machine->reply(
                $input,
                $capabilities,
                $this->deadline,
                $render,
                $observation,
            ),
        );

        if ($call->walksStack()) {
            return $reply;
        }

        if (! $this->scripts->hasHandler($identity->sessionId, NativeHookObservation::TRIGGER)) {
            return $reply;
        }

        return $this->machine->reply($observation, $capabilities, $this->deadline, static fn () => $reply);
    }

    private function isNativeChildCall(
        HookPayload $input,
        DriverAdapter $adapter,
    ): bool {
        return $input->isFromNativeChild() || $input->callsAnyOf($adapter->nativeChildTools());
    }
}
