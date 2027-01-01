<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Live\LiveGroup;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Enums\MainAgentStatus;
use Domain\Core\Agents\Http\Filters\AgentListFilter;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\FillsListPages;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(AgentsIndexPage::class)]
final class AgentsIndexPageTest extends EngineTestCase
{
    use FillsListPages;
    use ReadsLiveEvents;
    use RecordsNativeChildren;
    use SeedsAssignments;

    public function test_the_agents_show_newest_number_first(): void
    {
        $actor = $this->actor();
        $agents = $this->domain(AgentsApi::class);

        $first = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $newest = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace'),
            ),
        );

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Agents')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.href', route('agents.show', $newest->id)));
    }

    public function test_the_list_follows_the_runs_of_its_own_agents_and_not_those_of_a_subagent(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $events = $this->liveEventsOf(route('agents.index'), 'results');

        $runsOf = static fn (AgentResource $agent): string => LiveGroup::listenedNameAt(
            DriverRunShownEvent::class,
            RecordReference::toActor($agent->actorId),
        );

        $started = new DriverRunStarted('run', $parent->actorId, 'inbox:7', DriverRunType::Terminal, new None());

        $this->assertContains($runsOf($parent), LiveGroup::broadcastNamesOf($started));
        $this->assertContains($runsOf($parent), $events);
        $this->assertNotContains($runsOf($child), $events);
        $this->assertNotContains(LiveGroup::listenedNameOf(DriverRunShownEvent::class), $events);
    }

    public function test_an_agent_says_terminal_or_headless_after_what_runs_it_now_on_the_list_and_its_page(): void
    {
        $this->actor();

        $agent = $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
        ));

        $runs = [
            'first' => [TerminalDriver::class, 'Terminal'],
            'second' => [RelayDriver::class, 'Headless'],
            'third' => [TerminalDriver::class, 'Terminal'],
        ];

        foreach ($runs as $token => [$driver, $word]) {
            $this->travel(1)->seconds();
            $this->dispatch(new CreateDriverRunCommand(
                $agent->actorId,
                '7',
                DriverRun::hashOf($token),
                $driver,
                DriverRunType::Terminal,
            ));

            $says = static fn (string $line): bool => str_contains($line, " · {$word} · ");

            $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
                ->where('results.items.0.line', $says));
            $this->get(route('agents.show', $agent->id))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.fields.0.value', $says));
        }
    }

    public function test_no_agents_shows_the_empty_list(): void
    {
        $this->actor();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page->where('results.isBlank', true));
    }

    public function test_the_landing_offers_quick_actions_and_lists_no_accounts(): void
    {
        $this->actor();

        $this->accountId();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('frame.actions.primary')
            ->where('landingCards.0.action', AddAccountDialogData::addAction()->toArray())
            ->has('landing.sections', 0));
    }

    public function test_a_native_agent_is_listed_where_the_agent_that_started_it_works(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude', None::create()));

        $placed = [];

        foreach (AgentListFilter::cases() as $filter) {
            $shown = Agent::query()->tap(fn (Builder $agents) => $filter->filter($agents))->pluck('id');

            if ($shown->contains($host->id)) {
                $placed[] = $shown->contains($child->id);
            }
        }

        $this->assertNotContains(false, $placed);
    }

    public function test_the_agents_stand_in_sections_by_what_they_do_now(): void
    {
        $accountId = $this->codexAccount('Work');
        $idle = $this->agentOn($accountId);
        $working = $this->agentOn($accountId);
        $offline = $this->terminalAgent();
        $tokenHash = DriverRun::hashOf('token');

        $this->dispatch(new CreateDriverRunCommand($working->actorId(), '7', $tokenHash, AppServerDriver::class));

        $this->asActor($idle, fn () => $this->dispatch(new RecordActorPresenceCommand($idle->actorId())));

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', fn (Collection $items): bool => $items->pluck('section', 'key')->all() === [
                $working->id => MainAgentStatus::Working->value,
                $idle->id => MainAgentStatus::Idle->value,
                $offline->id => MainAgentStatus::Offline->value,
            ])
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'key')->all() === [
                MainAgentStatus::Working->value => 1,
                MainAgentStatus::Idle->value => 1,
                MainAgentStatus::Offline->value => 1,
            ]));
    }

    public function test_an_agent_in_a_container_is_offline_once_it_is_offline_though_its_run_is_open(): void
    {
        $agent = $this->agentOn($this->codexAccount('Work'));

        $this->openRunOutsideATurn($agent, AppServerDriver::class);
        $this->asActor($agent, fn () => $this->dispatch(new RecordActorPresenceCommand($agent->actorId())));
        $this->assertStandsUnder($agent, MainAgentStatus::Idle);

        $this->dispatch(new MarkActorOfflineCommand($agent->actorId()));
        $this->assertStandsUnder($agent, MainAgentStatus::Offline);
    }

    public function test_an_agent_at_a_terminal_is_there_only_while_a_run_of_it_is_open(): void
    {
        $agent = $this->terminalAgent();

        $this->asActor($agent, fn () => $this->dispatch(new RecordActorPresenceCommand($agent->actorId())));
        $this->assertStandsUnder($agent, MainAgentStatus::Offline);

        $this->openRunOutsideATurn($agent, TerminalDriver::class);
        $this->assertStandsUnder($agent, MainAgentStatus::Idle);
    }

    public function test_a_section_goes_on_on_the_second_page_with_its_full_count(): void
    {
        $accountId = $this->codexAccount('Work');
        $oldest = $this->agentOn($accountId);
        $newer = $this->agentOn($accountId);

        $this->addRecordsLike(Agent::class, $oldest->id, 50, ['actor_id']);

        $this->get('/agents?page=2')->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'results.items',
                fn (Collection $items): bool => $items->pluck('key')->all() === [$newer->id, $oldest->id],
            )
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'key')->all() === [
                MainAgentStatus::Offline->value => 52,
            ]));
    }

    public function test_only_main_agents_are_listed_searched_and_counted(): void
    {
        [$main, $child] = $this->assignedFamily();

        $grandchild = $this->childOf($child);

        foreach ([$main, $child, $grandchild] as $agent) {
            $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new('Grace')));
        }

        foreach (['/agents', '/agents?search=grace'] as $address) {
            $this->get($address)->assertInertia(fn (AssertableInertia $page) => $this->listsOnly($page, $main));
        }

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.line', trans_choice('agents.landing.agent_count', 1, ['count' => 1])));
    }

    public function test_the_page_of_a_child_stands_beside_the_list_of_main_agents(): void
    {
        [$main, $child] = $this->assignedFamily();

        $this->get(route('agents.show', $child->id))
            ->assertInertia(fn (AssertableInertia $page) => $this->listsOnly($page, $main));
    }

    public function test_a_child_whose_parent_was_deleted_is_still_not_listed(): void
    {
        [$main] = $this->assignedFamily();

        $this->dispatch(new DeleteAgentCommand($main->id, DeleteAgentData::new(true)));

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page->where('results.items', []));
    }

    /**
     * Opens a run of the agent that has no turn running.
     *
     * @param  AgentResource  $agent
     * @param  class-string<Driver>  $driver
     */
    private function openRunOutsideATurn(AgentResource $agent, string $driver): void
    {
        $tokenHash = DriverRun::hashOf('open');
        $type = DriverRunType::Terminal;

        $this->dispatch(new CreateDriverRunCommand($agent->actorId(), '7', $tokenHash, $driver, $type));
    }

    /**
     * Holds when the page lists the agent under the status.
     */
    private function assertStandsUnder(AgentResource $agent, MainAgentStatus $status): void
    {
        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $agent->id)
            ->where('results.items.0.section', $status->value));
    }

    /**
     * Holds when the list is the one agent, found and counted.
     */
    private function listsOnly(AssertableInertia $page, AgentResource $agent): AssertableInertia
    {
        return $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $agent->id)
            ->where('results.total', 1)
            ->where('results.sections.0.total', 1);
    }

    /**
     * An agent that works at a terminal of the user's machine, with none connected.
     */
    private function terminalAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}
