<?php

declare(strict_types=1);

namespace Tests\Fixtures\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Agents\AgentContext;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\SignedCall;
use App\Sessions\Support\StartProfilePin;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackHandler;
use App\States\Data\StackTarget;
use App\States\StackTransaction;
use App\Support\StackOperationDeadline;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Application;
use Tests\Support\TestStartAuthority;

/**
 * An agent's session the test journal opened, acting as the agent with the token its runs sign their calls with.
 */
final readonly class TestStart
{
    private function __construct(
        public Agent $agent,
        public AgentSession $session,
        public string $token,
    ) {}

    public static function of(Agent $agent, AgentSession $session, string $token): self
    {
        return new self($agent, $session, $token);
    }

    /**
     * Starts a fresh request as this agent and session, binding what the agent middleware binds for its call.
     */
    public function startRequest(Application $app): void
    {
        $call = new SignedCall('call-1', CarbonImmutable::now(), SignedCall::digestOf(''));
        $app->forgetScopedInstances();
        $app->instance(AgentContext::class, AgentContext::ofSession($this->session, $call));
        $app->make(CurrentActorSetter::class)->set(
            ActorReference::forAgent($this->agent->id),
            TestStartAuthority::forAgent($this->agent->id),
        );
    }

    public function openStack(Application $app): void
    {
        $target = new StackTarget($this->agent->id, $this->session->id);
        $handler = $app->make(OpenSessionStackHandler::class);
        $open = new OpenSessionStackCommand($target->sessionId);
        $app->make(StackTransaction::class)->runAdmittedForTarget(
            $target,
            new StackOperationDeadline(),
            fn () => $handler->handle($open),
        );
    }

    /**
     * The headers of a call the agent's run sends: its token and a JSON body.
     *
     * @return array<string, string>
     */
    public function serverHeaders(): array
    {
        return [
            'HTTP_AUTHORIZATION' => "Bearer {$this->token}",
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];
    }

    /**
     * The profile this start was pinned to.
     */
    public function pin(): StartProfilePin
    {
        return new StartProfilePin($this->session->profile_key, (int) $this->session->profile_revision);
    }
}
