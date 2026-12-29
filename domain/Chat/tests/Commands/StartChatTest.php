<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(StartChatCommand::class)]
final class StartChatTest extends EngineTestCase
{
    use SeedsAccounts;

    private const array CHAT = ['title' => 'Fix the login', 'message' => 'The login page answers 500. Find out why.'];

    public function test_the_new_agent_of_one_signed_in_on_the_users_machine_runs_on_an_account_of_the_journal(): void
    {
        $this->actor();

        $first = $this->conversation();
        $heldAccountId = $this->codexAccount('Held');
        $agent = $this->agentIn($first);

        $this->signInOnOwnMachine($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasNoErrors();
        });

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();

        $this->assertSame($heldAccountId, $started->account_id);
    }

    public function test_an_agent_signed_in_on_the_users_machine_is_refused_when_the_journal_holds_no_account(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->signInOnOwnMachine($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasErrors([
                __('chat.chat_start_refused.without_held_account', ['provider' => new CodexAccountProvider()->label()]),
            ]);
        });

        $this->assertSame(1, Agent::query()->count());
    }

    /**
     * Makes the account of the chat's agent the sign-in on its user's own machine.
     */
    #[WritesRecords('the sign-in on a machine, which only a terminal there reports')]
    private function signInOnOwnMachine(StartedConversationData $conversation): void
    {
        $agent = Agent::query()->where('actor_id', $conversation->agentActorId)->sole();

        Account::query()->whereKey($agent->account_id)->update(['actor_id' => $this->current()->actor()->actorId()]);
    }

    /**
     * A chat of the user with an agent of its own.
     */
    private function conversation(): StartedConversationData
    {
        return $this->domain(AgentsApi::class)->start(
            new OnServer(),
            new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'high'),
            'Talk',
            new Some($this->codexAccount('Work')),
        )->conversation();
    }

    /**
     * @param  StartedConversationData  $conversation
     * @return Actor
     */
    private function agentIn(StartedConversationData $conversation): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId);
    }
}
