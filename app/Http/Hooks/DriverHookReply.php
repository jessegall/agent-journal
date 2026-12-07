<?php

declare(strict_types=1);

namespace App\Http\Hooks;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Drivers\Contracts\DriverAdapter;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\DriverReplyShape;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\NativeHookObservation;
use App\Http\Requests\Hooks\HookRequest;
use App\Http\Resolvers\Hooks\HookAdapterResolver;
use App\States\Contracts\ScriptMomentRunner;
use App\States\StackAccess;
use App\Support\StackOperationDeadline;
use Closure;

/**
 * The reply to one hook call of a driver: a call from the driver's own subagents is refused, every other call walks
 * the calling agent's stack, and a call that does not walk it still reaches the scripts that wait on the moment.
 * It holds the calling agent, so it is made for each request.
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
        \App\Drivers\Hooks\Dtos\HookPayload $hookInput,
        \App\Drivers\Contracts\DriverAdapter $adapter,
    ): bool
    {
        return $hookInput->isFromNativeChild() || $hookInput->callsAnyOf($adapter->nativeChildTools());
    }
}
