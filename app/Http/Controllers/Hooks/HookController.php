<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Access\Exceptions\StackLockTimedOut;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\AgentStateMachine;
use App\Agents\Contracts\HookInput;
use App\Agents\Exceptions\UnreadablePayload;
use App\Drivers\Contracts\DriverAdapterRegistry as DriverAdapterRegistryContract;
use App\Drivers\Exceptions\HookProtocolUnknown;
use App\Drivers\Exceptions\UnsupportedHook;
use App\Drivers\Hooks\Data\HookFailure;
use App\Drivers\Hooks\Data\HookResponse;
use App\Drivers\Hooks\DriverReplies;
use App\Drivers\Hooks\Exceptions\HookDigestChanged;
use App\Drivers\Hooks\NativeHookObservation;
use App\Http\Requests\Hooks\HookRequest;
use App\Scripts\ScriptMomentExecution;
use App\States\Exceptions\HookIdentityExpired;
use App\States\Exceptions\IncomingWorkFailed;
use App\States\StackAccess;
use App\Support\Exceptions\ConversationIncompatible;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Answers one native hook call: the adapter reads the payload, shell commands included, before the state machine
 * takes the stack lock, and the reply goes back to the host exactly as it was recorded.
 */
final readonly class HookController
{
    public function __construct(
        private DriverAdapterRegistryContract $adapters,
        private StackOperationDeadline $deadline,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * The stack access and the machine are asked for per call: a controller lives on its route across requests,
     * so anything that holds the calling agent must not be kept on it.
     */
    public function __invoke(
        HookRequest $request,
        StackAccess $access,
        AgentStateMachine $machine,
        ScriptMomentExecution $scripts,
    ): JsonResponse {
        // A hook address names a protocol no adapter reads: there is no such endpoint.
        if (! $this->adapters->supports($request->driver())) {
            throw new NotFoundHttpException(HookProtocolUnknown::for($request->driver())->getMessage());
        }

        $adapter = $this->adapters->for($request->driver());

        try {
            $hookInput = $request->toData();

            if ($hookInput->isFromNativeChild() || $hookInput->callsAnyOf($adapter->nativeChildTools())) {
                $reason = $this->texts->render('core.drivers.own_subagents');
                $refusal = DriverReplies::denyTool($reason, []);

                return new JsonResponse(HookResponse::from($refusal));
            }

            $identity = $access->hookIdentity();
            $observation = NativeHookObservation::fromPayload($request->driver(), $identity, $hookInput);
            $call = $adapter->callFor($hookInput, $identity);
            $capabilities = $adapter->capabilities();
            $deadline = $this->deadline;

            $reply = $call->replyWith(
                fn (HookInput $input, Closure $render) => $machine->reply(
                    $input,
                    $capabilities,
                    $deadline,
                    $render,
                    $observation,
                ),
            );

            if (! $call->walksStack()) {
                $compiled = $scripts->compiledFor($identity->sessionId);

                if (isset($compiled->handlers[NativeHookObservation::TRIGGER])) {
                    $reply = $machine->reply($observation, $capabilities, $deadline, static fn () => $reply);
                }
            }
        } catch (UnsupportedHook|UnreadablePayload $refused) {
            return $this->failure($refused->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (HookIdentityExpired|HookDigestChanged|ConversationIncompatible $conflict) {
            return $this->failure($conflict->getMessage(), Response::HTTP_CONFLICT);
        } catch (StackLockTimedOut|IncomingWorkFailed $unavailable) {
            return $this->failure($unavailable->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(HookResponse::from($reply));
    }

    private function failure(string $message, int $status): JsonResponse
    {
        return new JsonResponse(HookFailure::from(['message' => $message]), $status);
    }
}
