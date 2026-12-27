<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Domains\Paginated;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateChatController::class)]
final class CreateChatControllerOfDomainsTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string LABEL = 'Fix the login';

    public function test_a_new_chat_starts_an_agent_on_the_chosen_account_model_and_effort_and_opens(): void
    {
        Queue::fake();

        $viewer = $this->actor();

        $accountId = $this->codexAccount('Work');

        $profile = $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Reviewer',
                    driver: new CodexAccountProvider(),
                    model: 'gpt-6-luna',
                    brief: 'Review.',
                ),
            ),
        );

        $response = $this->post('/chats', [
            'choices' => ['profile' => $profile->id, 'image' => ''],
            'body' => 'The login drops.',
            'label' => self::LABEL,
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($viewer))->first();
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::all(), new Paginated(1))->firstOrFail();

        $response->assertRedirect(route('chats.show', $chat->id));
        $this->assertSame(self::LABEL, $chat->label);
        $this->assertSame($profile->id, Profile::query()->forAgent($agent->actorId)->sole()->id);

        $expected = [$viewer->actorId(), $agent->actorId];

        $actual = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($chat->id))
            ->sole()
            ->memberActorIds();

        $this->assertEqualsCanonicalizing(
            $expected,
            $actual,
        );

        $this->assertSame([new CodexAccountProvider()->agentDriver(), Model::Luna, Effort::High], [
            $agent->driver,
            $agent->model,
            $agent->effort,
        ]);
    }
}
