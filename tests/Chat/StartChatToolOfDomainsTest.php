<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfileFilters;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartChatTool::class)]
final class StartChatToolOfDomainsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private const array CHAT = ['title' => 'Fix the login', 'message' => 'The login page answers 500. Find out why.'];

    public function test_the_new_agent_works_by_the_profile_named_on_its_model_and_provider(): void
    {
        // The first turn of the new agent is the work of a queue, not of the call.
        Queue::fake([ReplyToMessage::class]);

        $this->actor();

        $first = $this->conversation();
        $claudeAccountId = $this->heldAccount(new ClaudeAccountProvider(), 'Held');
        $agent = $this->agentIn($first);
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Checker',
            driver: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: 'Check the server.',
        )));

        $this->asActor($agent, function () use ($agent, $first, $profile): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, [...self::CHAT, 'profile' => $profile->id])->assertHasNoErrors();
        });

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();
        $worksBy = $this->domain(ProfilesApi::class)->findMany(ProfileFilters::forAgent($started->actor_id));

        $this->assertSame($profile->id, $worksBy->values()->firstOrFail()->id);
        $this->assertSame('sonnet', $started->model->value);
        $this->assertSame($claudeAccountId, $started->account_id);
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
