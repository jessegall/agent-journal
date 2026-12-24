<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\ModelSearch;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddHiddenProfileAgentCommand::class)]
final class AddHiddenProfileAgentTest extends EngineTestCase
{
    use SeedsProfiles;

    private const string KEY = 'chat.sample';

    private const string BRIEF = 'Help with the sample, briefly.';

    public function test_the_profile_of_a_key_is_made_once_and_then_gets_the_new_values(): void
    {
        $this->actor();

        $first = $this->hiddenProfile(self::KEY);
        $second = $this->hiddenProfile(self::KEY, ['brief' => self::BRIEF]);

        $this->assertSame($first->id, $second->id);

        $this->assertDatabaseHas('profiles', [
            'key' => self::KEY,
            'brief' => self::BRIEF,
        ]);
    }

    public function test_no_list_page_search_or_read_gives_it(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile(self::KEY);
        $profiles = $this->domain(ProfilesApi::class);

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page->has('results.items', 0));

        $this->assertCount(0, $profiles->findMany(ProfileFilters::all()->limit(10)));
        $this->assertTrue($profiles->findById($hidden->id)->isEmpty());
        $search = $this->app->make(ModelSearch::class, ['model' => Profile::class, 'attributes' => ['name']]);

        $this->assertSame([], $search->find(new SearchQuery($hidden->name, 5)));
    }

    public function test_its_agent_stands_in_no_list_total_or_search_of_agents(): void
    {
        $this->actor();

        $shown = $this->agentActor();
        $hidden = $this->agentActor();

        $this->hiddenProfile(self::KEY, agentActorId: new Some($hidden->actorId()));

        $agents = $this->domain(AgentsApi::class);
        $agent = $agents->findMany(AgentFilters::forActors($hidden->actorId())->limit(1))->sole();
        $listed = $agents->findMany(AgentFilters::main()->listed()->limit(10))->pluck('actorId')->all();

        $this->assertSame([$shown->actorId()], $listed);

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('landing.line', trans_choice('agents.landing.agent_count', 1, ['count' => 1])));

        JournalServer::tool(IndexAgentsTool::class)->assertSee('"total":1')->assertDontSee($agent->id);

        $search = $this->app->make(ModelSearch::class, ['model' => Agent::class, 'attributes' => ['name']]);

        $this->assertSame([], $search->find(new SearchQuery($agent->name, 5)));
    }

    public function test_it_is_neither_changed_nor_deleted_by_hand(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile(self::KEY);

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateProfileCommand($hidden->id, UpdateProfileData::new('Mine'))),
            ProfileRefused::class,
        );

        $this->assertThrows(fn () => $this->dispatch(new DeleteProfileCommand($hidden->id)), ProfileRefused::class);
    }

    public function test_the_agent_works_by_the_hidden_profile_of_the_key(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->recordEvents();

        $hidden = $this->hiddenProfile(self::KEY, agentActorId: new Some($agent->actorId()));

        $this->assertSame($hidden->id, Profile::query()->forAgent($agent->actorId())->sole()->id);

        $this->assertRaised(
            ProfileAgentAdded::class,
            static fn (ProfileAgentAdded $event): bool => $event->actorId === $agent->actorId(),
        );
    }
}
