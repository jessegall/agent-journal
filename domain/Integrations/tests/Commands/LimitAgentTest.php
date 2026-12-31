<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LimitAgentCommand::class)]
final class LimitAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsServices;

    private Actor $user;

    private string $agentsAccountId;

    private IntegrationAccount $weather;

    private AgentResource $agent;

    private string $chatId;

    /**
     * A user with a connected service, and an agent that works in their chat.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->user = $this->actor();
        $this->weather = $this->weatherAccount($this->user);
        $this->agentsAccountId = $this->codexAccount('Agents');
        $this->agent = $this->agentOn($this->agentsAccountId);
        $this->chatId = $this->openInbox('Work', [$this->user, $this->agent])->id;

        $this->workInRun($this->actorOf($this->agent), $this->chatId);
    }

    public function test_without_a_list_an_agent_uses_what_its_chat_allows_and_with_one_only_what_is_on_it(): void
    {
        $this->assertNotSame([], $this->offers($this->agent));

        $this->limit($this->agent, []);
        $this->assertSame([], $this->offers($this->agent));
        $this->assertFalse($this->mayUse($this->agent));

        $this->limit($this->agent, [$this->weather->id => ChatAccountAccess::NeedsApproval]);
        $this->assertTrue($this->mayUse($this->agent));
        $this->assertNotContains(false, array_column($this->offers($this->agent), 'needsApproval'));

        $this->dispatch(new LimitAgentCommand($this->agent->id));
        $this->assertNotSame([], $this->offers($this->agent));
    }

    public function test_a_service_connected_after_the_list_is_not_on_it(): void
    {
        $this->limit($this->agent, [$this->weather->id => ChatAccountAccess::AtOnce]);

        $later = $this->weatherAccount($this->user);

        $ids = array_values(array_unique(array_column($this->offers($this->agent), 'accountId')));
        $this->assertSame([$this->weather->id], $ids);
        $this->assertFalse($this->app->make(IntegrationAccountPolicy::class)->use(
            $this->actorOf($this->agent),
            $later,
        ));
    }

    public function test_a_service_the_user_turns_off_afterwards_is_gone_whatever_the_list_says(): void
    {
        $this->limit($this->agent, [$this->weather->id => ChatAccountAccess::AtOnce]);

        $data = SetChatAccountData::new($this->chatId, ChatAccountAccess::Off);
        $this->asActor($this->user, fn () => $this->dispatch(new SetChatAccountCommand($this->weather->id, $data)));

        $this->assertSame([], $this->offers($this->agent));
        $this->assertFalse($this->mayUse($this->agent));
    }

    public function test_an_agent_below_a_limited_one_never_has_more(): void
    {
        $child = $this->childOf($this->agent);

        $this->limit($this->agent, []);
        $this->limit($child, [$this->weather->id => ChatAccountAccess::AtOnce]);

        $this->assertSame([], $this->offers($child));
    }

    public function test_a_service_that_is_gone_is_left_out_of_a_list(): void
    {
        $this->limit($this->agent, ['01arz3ndektsv4rrffq69g5fav' => ChatAccountAccess::AtOnce]);

        $this->assertSame([], $this->offers($this->agent));
    }

    public function test_only_the_user_or_an_agent_above_may_set_the_list(): void
    {
        $child = $this->childOf($this->agent);
        $other = $this->agentOn($this->agentsAccountId);
        $stranger = $this->newActor();

        foreach ([[$child, $child], [$child, $this->agent], [$other, $child], [$stranger, $child]] as [$who, $whom]) {
            $actor = $who instanceof AgentResource ? $this->actorOf($who) : $who;

            $this->assertThrows(
                fn () => $this->asActor($actor, fn () => $this->limit($whom, [])),
                IntegrationAccountRefused::class,
            );
        }

        $this->asActor($this->actorOf($this->agent), fn () => $this->limit($child, []));
        $this->asActor($this->user, fn () => $this->limit($this->agent, []));

        $this->assertSame([], $this->offers($child));
    }

    public function test_a_subagent_of_the_agents_own_program_takes_no_list_of_its_own(): void
    {
        $runId = $this->workInRun($this->actorOf($this->agent), $this->chatId)->id;
        $child = $this->startedChildOf($this->agent, $runId);

        $this->assertThrows(
            fn () => $this->asActor($this->user, fn () => $this->limit($child, [])),
            static fn (IntegrationAccountRefused $refused): bool => $refused->refusal === 'integration.limit_native',
        );
    }

    public function test_a_list_takes_no_access_the_service_does_not_have(): void
    {
        $this->assertThrows(
            fn () => $this->limit($this->agent, [$this->weather->id => ChatAccountAccess::Chosen]),
            IntegrationAccountRefused::class,
        );
    }

    public function test_the_refusal_of_a_listed_off_action_says_whom_to_ask(): void
    {
        [$offer] = $this->offers($this->agent);
        $this->limit($this->agent, []);

        $this->assertThrows(
            fn () => $this->app->make(OfferedActionReader::class)->get($this->agent->actorId, $offer->reference()),
            static fn (ActionRefused $refused): bool => $refused->refusal === 'action.not_on_list',
        );
    }

    /**
     * Gives the agent the list.
     *
     * @param  array<string, ChatAccountAccess>  $accesses
     */
    private function limit(AgentResource $agent, array $accesses): void
    {
        $this->dispatch(new LimitAgentCommand($agent->id, new Some($accesses)));
    }

    /**
     * The actions the agent is offered now.
     *
     * @return list<OfferedAction>
     */
    private function offers(AgentResource $agent): array
    {
        return $this->app->make(OfferedActionReader::class)->all($agent->actorId);
    }

    /**
     * Whether the agent may use the weather service now.
     */
    private function mayUse(AgentResource $agent): bool
    {
        $isListed = $this->app->make(ChatOwnerAccountReader::class)->usableNowBy($this->actorOf($agent)) !== [];
        $policy = $this->app->make(IntegrationAccountPolicy::class);

        $this->assertSame($isListed, $policy->use($this->actorOf($agent), $this->weather));

        return $isListed;
    }

    /**
     * The actor the agent is.
     */
    private function actorOf(AgentResource $agent): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
    }

    /**
     * A new agent the parent gave work in an inbox of their own, which it works in from here.
     */
    private function childOf(AgentResource $parent): AgentResource
    {
        $child = $this->agentOn($this->agentsAccountId);
        $inboxId = $this->openInbox('Below', [$parent, $child])->id;
        $data = AssignmentReceiptData::new("inbox:{$this->chatId}", hash('sha256', $child->id), hash('sha256', 'work'));

        $this->dispatch(new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Look it up.', $data));
        $this->workInRun($this->actorOf($child), $inboxId);

        return $child;
    }
}
