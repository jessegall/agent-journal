<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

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
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CreateChatController::class)]
final class CreateChatControllerTest extends EngineTestCase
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

    public function test_a_new_chat_opens_on_the_start_of_its_agent_before_any_worker_took_the_turn(): void
    {
        Queue::fake();

        $this->actor();

        $response = $this->post('/chats', [
            'body' => 'The login drops.',
            'label' => self::LABEL,
            'account' => $this->codexAccount('Work'),
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $page = $response->headers->get('Location');

        $this->get($page)->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('agentStarts.starts', 1)
            ->where('agentStarts.starts.0.status', 'running')
            ->where('agentStarts.starts.0.steps.0.status', 'waiting'));
    }

    public function test_a_project_that_is_not_among_the_choices_is_refused_before_an_agent_is_made(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->withExceptionHandling()->post('/chats', [
            'body' => 'The login drops.',
            'label' => self::LABEL,
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'project' => '01JZZZZZZZZZZZZZZZZZZZZZZZ',
        ])->assertSessionHasErrors('project');

        $this->assertCount(0, $this->domain(AgentsApi::class)->findMany(AgentFilters::all(), new Paginated(1)));
    }

    public function test_without_projects_a_chat_still_starts(): void
    {
        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ProjectsDomain::class]))]);

        $this->restartDomains();

        Queue::fake();

        $viewer = $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->post('/chats', [
            'body' => 'The login drops.',
            'label' => self::LABEL,
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $this->assertCount(1, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($viewer)));
    }
}
