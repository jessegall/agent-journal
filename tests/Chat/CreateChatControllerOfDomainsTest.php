<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Domains\Paginated;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\HoldsDeferredWork;

#[TestSubject(CreateChatController::class)]
final class CreateChatControllerOfDomainsTest extends EngineTestCase
{
    use ConnectsMachines;
    use CountsDatabaseQueries;
    use HoldsDeferredWork;
    use SeedsAccounts;
    use SeedsStorage;

    private const string LABEL = 'Fix the login';

    /**
     * The queries of a new chat in a project, which goes up only for new work. Two of them ask whether anybody from outside
     * ever took part, whose answers are kept in the cache from then on.
     */
    private const int QUERIES = 100;

    public function test_a_chat_on_a_machine_uses_its_local_codex_sign_in(): void
    {
        $this->actor();
        $accountId = $this->codexAccount('Work');
        $project = $this->readyProject();
        $machine = $this->onlineMachine('Laptop 2');

        $this->post('/chats', [
            'body' => 'Review the project.',
            'label' => 'Review',
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'project' => $project->id,
            'machine' => $machine->name->get(),
        ])->assertRedirect();

        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::all(), new Paginated(1))->firstOrFail();
        $account = $this->domain(AccountsApi::class)->findOrFailById($agent->accountId);
        $this->assertTrue($account->isLocal);
    }

    public function test_a_new_chat_in_a_project_starts_no_program_or_container_before_it_answers(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $project = $this->readyProject();
        $docker = $this->agentsDocker();

        Queue::fake();
        Process::fake();

        Http::preventStrayRequests();

        $this->holdDeferredWork();

        $response = null;

        $queries = $this->questionsOf(function () use (&$response, $accountId, $project): void {
            $response = $this->post('/chats', [
                'body' => 'The login drops when the session ends.',
                'account' => $accountId,
                'model' => 'gpt-6-luna',
                'effort' => 'high',
                'project' => $project->id,
                'folder' => FolderMode::SeparateCopy->value,
            ]);
        });

        $response->assertRedirect();
        Process::assertNothingRan();
        $this->assertSame([], $docker->builtImages);
        $this->assertSame([], $docker->volumes);
        $this->assertSame([], $docker->startedContainers);
        $this->assertCount(self::QUERIES, $queries);

        $this->get($response->headers->get('Location'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('conversation.mayWrite', true)
            ->where('layout.tabs.0.label', __('chat.unnamed'))
            ->has('agentStarts.starts', 1));

        $this->assertSame([], $docker->startedContainers);
    }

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
            'choices' => [
                'profile' => $profile->id,
                'image' => '',
            ],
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
