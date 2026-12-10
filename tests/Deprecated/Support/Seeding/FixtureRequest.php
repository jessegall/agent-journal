<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Agents\AgentContext;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\StopRequested;
use App\Agents\SignedCall;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;
use App\Deprecated\Drivers\Hooks\Enums\ToolAllowance;
use App\Deprecated\Http\Hooks\AgentStateMachine;
use App\Deprecated\Sessions\Enums\TransportProfileType;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\StackOperationDeadline;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Foundation\Application;
use Tests\Deprecated\Support\Bus\CommandAllowance;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\TestStartAuthority;
use Throwable;

/**
 * Who the request a test's journal acts in acts as: one agent, user or inbox member, bound the way the authenticating
 * middleware binds them, and a selection that fails puts the one before it back.
 */
final class FixtureRequest
{
    private const int HOOK_DEADLINE_MILLISECONDS = 3000;

    private Closure|null $selected = null;

    private int $hookCallCount = 0;

    public function __construct(private readonly Application $app) {}

    public function asAgent(string $agentId, string $sessionId): void
    {
        $this->select(fn () => $this->bindAgent(new StackTarget($agentId, $sessionId), 'call-1'));
    }

    /**
     * Sends the hook through the target agent's state machine under a signed call id of its own, refusing writes
     * outside a command as the hook route does, and returns the stack's answer; the test driver replies to a stop
     * with its stop reply and to every other hook with an allow, and the selection in place comes back on every exit.
     */
    public function replyHook(StackTarget $target, HookInput $input, DriverCapability $capabilities): HookReply
    {
        $replied = null;
        $callId = 'hook-call-'.++$this->hookCallCount;
        $render = function (HookReply $reply, AgentTextRenderer $texts) use (&$replied, $input) {
            $replied = $reply;

            return $input instanceof StopRequested
                ? DriverReplyShape::stop($reply, $texts)
                : DriverReplyShape::allowTool($reply->shownContext($texts), ToolAllowance::AllowDecision);
        };

        $this->during(
            fn () => $this->bindAgent($target, $callId),
            fn () => $this->app->make(CommandAllowance::class)->forbidDuring(
                fn () => $this->app->make(AgentStateMachine::class)->reply(
                    $input,
                    $capabilities,
                    new StackOperationDeadline(self::HOOK_DEADLINE_MILLISECONDS),
                    $render,
                ),
            ),
        );

        return $replied ?? throw FixtureRefused::hookReplayed($callId);
    }

    /**
     * An agent known only by its id, acting under the authority its start gives it, with no session bound.
     */
    public function asAgentId(string $agentId): void
    {
        $this->select(fn () => $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::forAgent($agentId),
            TestStartAuthority::forAgent($agentId),
        ));
    }

    /**
     * The user signed in, under the owner's authority the tests act with; the journal's owner stays whoever it was.
     */
    public function asUser(User $user): void
    {
        $this->select(function () use ($user): void {
            $this->app->make(AuthFactory::class)->guard()->setUser($user);
            $this->actAsUser($user->id, new OwnerAuthority('test'));
        });
    }

    /**
     * A user known only by its id, with no one signed in: a user the journal may not hold at all.
     */
    public function asUserId(string $userId): void
    {
        $this->select(fn () => $this->actAsUser($userId, new OwnerAuthority('test')));
    }

    /**
     * An admitted user who is not the owner, signed in under the inbox-only authority its sign-in gives it.
     */
    public function asInboxMember(User $user): void
    {
        $this->select(function () use ($user): void {
            $this->app->make(AuthFactory::class)->guard()->setUser($user);
            $this->actAsUser($user->id, new InboxMemberAuthority('test'));
        });
    }

    public function asInboxMemberId(string $userId): void
    {
        $this->select(fn () => $this->actAsUser($userId, new InboxMemberAuthority('test')));
    }

    /**
     * No one: no signed-in user, no actor and no request authority.
     */
    public function asGuest(): void
    {
        $this->select(function (): void {});
    }

    /**
     * Binds the selection in place again, after something the test ran set an actor of its own.
     */
    public function reselect(): void
    {
        $this->restore($this->selected);
    }

    /**
     * Runs the work under another selection and puts the one in place back afterwards, whatever the work did.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(Closure $selection, Closure $work): mixed
    {
        $previous = $this->selected;

        try {
            $this->select($selection);

            return $work();
        } finally {
            $this->restore($previous);
        }
    }

    /**
     * Runs the work and keeps the selection it left; work that fails puts the selection before it back.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function keepingOnSuccess(Closure $work): mixed
    {
        $previous = $this->selected;

        try {
            return $work();
        } catch (Throwable $failure) {
            $this->restore($previous);

            throw $failure;
        }
    }

    private function select(Closure $selection): void
    {
        $previous = $this->selected;

        try {
            $this->clear();
            $selection();
            $this->selected = $selection;
        } catch (Throwable $failure) {
            $this->restore($previous);

            throw $failure;
        }
    }

    private function restore(Closure|null $previous = null): void
    {
        $this->clear();
        $this->selected = $previous;

        if ($previous !== null) {
            $previous();
        }
    }

    private function bindAgent(StackTarget $target, string $callId): void
    {
        $this->app->instance(AgentContext::class, new AgentContext(
            $target->agentId,
            $target->sessionId,
            new SignedCall($callId, CarbonImmutable::now(), str_repeat('a', 64)),
            null,
            TransportProfileType::Mcp,
        ));
        $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::forAgent($target->agentId),
            TestStartAuthority::forAgent($target->agentId),
        );
    }

    private function actAsUser(string $userId, AuthoritySource $authority): void
    {
        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser($userId), $authority);
    }

    /**
     * Forgets who the request in place acts as: its agent, its signed-in user and its actor; what the request bound in
     * its scope stays, as a switch of actor inside one request keeps it.
     */
    private function clear(): void
    {
        $this->app->forgetInstance(AgentContext::class);
        $this->app->make(AuthFactory::class)->guard()->forgetUser();
        $this->app->make(CurrentActorSetter::class)->clear();
    }
}
