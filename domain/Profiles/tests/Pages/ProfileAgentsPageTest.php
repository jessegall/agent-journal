<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Http\Pages\ProfileAgentsPage;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileAgentsPage::class)]
final class ProfileAgentsPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_agents_list_shows_only_the_agents_of_the_profile(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agentActor = $this->agentActor();
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();

        $this->agentActor();

        $this->domain(ProfilesApi::class)->addAgent($profile->id, $agentActor->actorId());

        $this->get(route('profiles.agents', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('agents.title'))
            ->where('breadcrumbs.0.href', route('profiles.index'))
            ->where('breadcrumbs.1.href', route('profiles.show', $profile->id))
            ->has('results.items', 1)
            ->where('results.items.0.key', $agent->id)
            ->where('landing.line', trans_choice('agents.landing.agent_count', 1, ['count' => 1])));
    }

    public function test_a_profile_no_agent_works_by_lists_none(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->agentActor();

        $this->get(route('profiles.agents', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }
}
