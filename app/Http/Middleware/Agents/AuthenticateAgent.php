<?php

declare(strict_types=1);

namespace App\Http\Middleware\Agents;

use App\Actors\Contracts\CurrentActorSetter;
use App\Actors\PresenceWindow;
use App\Agents\AgentContextFactory;
use App\Agents\Commands\RecordHeartbeat\RecordHeartbeatCommand;
use App\Bus\Contracts\CommandBus;
use App\Exceptions\CredentialRejected;
use App\Hosts\Exceptions\ApiSignatureInvalid;
use App\Support\ActorReference;
use App\Support\AgentContext;
use App\Support\ContainerScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an agent request by its start token and signed call, refreshes its session's heartbeat when the
 * stored one is stale, and makes its agent context and its actor the ones for this request only: both are forgotten
 * when it ends. A refused call gets one unauthenticated answer, whichever check failed.
 */
final readonly class AuthenticateAgent
{
    /**
     * The one refusal every failed check gives, so the answer never says which check failed.
     */
    private const string UNAUTHENTICATED = 'The call could not be authenticated with this start token.';

    public function __construct(
        private AgentContextFactory $contexts,
        private ContainerScope $scope,
        private CurrentActorSetter $actors,
        private CommandBus $commands,
        private PresenceWindow $presence,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $admitted = $this->contexts->admit($request);
        } catch (CredentialRejected|ApiSignatureInvalid) {
            return new JsonResponse(
                ['code' => 'unauthenticated', 'message' => self::UNAUTHENTICATED],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        $context = $admitted->context;

        return $this->scope->with(AgentContext::class, $context, fn (): Response => $this->actors->within(
            ActorReference::of($context),
            $admitted->authority,
            function () use ($context, $next, $request): Response {
                $this->refreshHeartbeatOf($context);

                return $next($request);
            },
        ));
    }

    /**
     * An authenticated call is a sign of life: it records a heartbeat when the stored one is older than the refresh window.
     */
    private function refreshHeartbeatOf(AgentContext $context): void
    {
        if (! $context->isHeartbeatOlderThan(
            CarbonImmutable::now()->subSeconds($this->presence->signedCallRefreshSeconds),
        )) {
            return;
        }

        $this->commands->run(new RecordHeartbeatCommand($context->sessionId));
    }
}
