<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Projects\ProjectsDomain;

#[Tests(CreateChatController::class)]
final class CreateChatControllerTest extends EngineTestCase
{
    private const string LABEL = 'Fix the login';

    private const string ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_new_chat_starts_an_agent_on_the_chosen_account_model_and_effort_and_opens(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $viewer = $this->actor();

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', 'Work');

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));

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
            'profile' => $profile->id,
            'label' => self::LABEL,
            'account' => self::ACCOUNT,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($viewer))->first();
        $agent = $this->domain(AgentsApi::class)->paginate(1, AgentFilters::all())->firstOrFail();

        $response->assertRedirect(route('chats.show', $chat->id));
        $this->assertSame(self::LABEL, $chat->label);
        $this->assertSame($profile->id, Profile::query()->forAgent($agent->actorId)->sole()->id);

        $expected = [$viewer->actorId(), $agent->actorId];
        $actual = $this->domain(InboxesApi::class)->findOrFail($chat->id, InboxFilters::all()->withMembers())->memberActorIds();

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

    public function test_a_project_that_is_not_among_the_choices_is_refused_before_an_agent_is_made(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $this->actor();

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', 'Work');

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));

        $this->withExceptionHandling()->post('/chats', [
            'label' => self::LABEL,
            'account' => self::ACCOUNT,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'project' => '01JZZZZZZZZZZZZZZZZZZZZZZZ',
        ])->assertSessionHasErrors('project');

        $this->assertCount(0, $this->domain(AgentsApi::class)->paginate(1, AgentFilters::all()));
    }

    public function test_without_projects_a_chat_still_starts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ProjectsDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

        $viewer = $this->actor();

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', 'Work');

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));

        $this->post('/chats', [
            'label' => self::LABEL,
            'account' => self::ACCOUNT,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $this->assertCount(1, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($viewer)));
    }
}
