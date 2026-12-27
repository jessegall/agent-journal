<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Http\Pages\ProjectDashboardPage;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ProjectDashboardPage::class)]
final class ProjectDashboardPageTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_it_opens_the_first_page_and_a_page_below_it_leads_back(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandEnds(self::printed([
            'overview' => [
                'title' => 'Overview',
                'blocks' => [
                    ['type' => 'heading', 'text' => 'Words'],
                    ['type' => 'text', 'text' => 'All is **well**.'],
                ],
            ],
            'words/long' => ['title' => 'Long words', 'parent' => 'overview', 'blocks' => []],
            'words/longest' => ['title' => 'The longest', 'parent' => 'words/long', 'blocks' => []],
        ]));
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Dashboard')
            ->where('dashboard.title', 'Overview')
            ->where('dashboard.parents', [])
            ->where('dashboard.blocks.0', ['text' => 'Words', 'type' => 'heading'])
            ->where('dashboard.blocks.1.html', "<p>All is <strong>well</strong>.</p>\n")
            ->where('dashboard.tabs.0.label', 'Project')
            ->where('dashboard.tabs.1.isOpen', true)
            ->whereNot('dashboard.madeAt', null)
            ->whereNot('dashboard.refreshHref', null)
            ->etc());

        $this->get($this->addressOf($choice, ['page' => 'words/long']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('dashboard.title', 'Long words')
                ->where('dashboard.parents.0.label', 'Overview')
                ->where('dashboard.parents.0.href', $this->addressOf($choice, ['page' => 'overview']))
                ->etc());

        $this->get($this->addressOf($choice, ['page' => 'words/longest']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('dashboard.parents.0.label', 'Overview')
                ->where('dashboard.parents.1.label', 'Long words')
                ->etc());
    }

    public function test_a_trend_shows_the_numbers_its_dashboards_kept(): void
    {
        $choice = $this->choiceWithDashboard();
        $blocks = [['type' => 'trend', 'title' => 'Sins', 'of' => 'sins', 'lessIsBetter' => true]];

        $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00:00'));

        foreach ([1725, 1511] as $number) {
            $this->commandEnds(new ContainerResult(new Some(0), (string) json_encode([
                'version' => 1,
                'start' => 'overview',
                'keep' => ['sins' => $number],
                'pages' => ['overview' => ['title' => 'Overview', 'blocks' => $blocks]],
            ])));
            $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));
            $this->travel(1)->days();
        }

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.blocks.0', [
                'points' => [['day' => '2026-12-23', 'value' => 1725], ['day' => '2026-12-24', 'value' => 1511]],
                'title' => 'Sins',
                'isLessBetter' => true,
                'type' => 'trend',
            ])
            ->etc());
    }

    public function test_before_the_first_one_it_shows_that_there_is_none_and_then_that_it_is_made(): void
    {
        Queue::fake();

        $choice = $this->choiceWithDashboard();

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.title', null)
            ->where('dashboard.busySince', null)
            ->etc());

        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.title', null)
            ->whereNot('dashboard.busySince', null)
            ->etc());
    }

    public function test_a_failed_try_and_a_newer_check_leave_the_last_dashboard_with_what_is_wrong(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->travel(1)->minutes();
        $run = $this->checkRunOf($choice);

        $this->commandEnds(new ContainerResult(new Some(1), 'out of words'));
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.title', 'Overview')
            ->whereNot('dashboard.failure', null)
            ->where('dashboard.newerCheckAt', $run->ended_at?->toIso8601String())
            ->etc());
    }

    public function test_someone_who_does_not_own_the_journal_reads_it_and_cannot_have_it_made_again(): void
    {
        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));
        $this->signIn($this->newActor());

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.title', 'Overview')
            ->where('dashboard.refreshHref', null)
            ->etc());
    }

    public function test_a_plugin_without_a_dashboard_is_not_found(): void
    {
        $this->withExceptionHandling();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->get($this->addressOf($this->switchedOnFor($this->projectWithCheckout(), $release)))->assertNotFound();
    }

    public function test_a_page_the_dashboard_does_not_have_is_not_found(): void
    {
        $this->withExceptionHandling();

        $choice = $this->choiceWithDashboard();

        $this->commandPrints('Overview');
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->get($this->addressOf($choice, ['page' => 'gone']))->assertNotFound();
    }

    /**
     * What a command prints that has these pages, the first of them open.
     *
     * @param  non-empty-array<string, array<string, mixed>>  $pages
     */
    private static function printed(array $pages): ContainerResult
    {
        $dashboard = ['version' => 1, 'start' => array_key_first($pages), 'pages' => $pages];

        return new ContainerResult(new Some(0), (string) json_encode($dashboard));
    }

    /**
     * Where the dashboard of the choice opens.
     *
     * @param  ProjectPluginResource  $choice
     * @param  array<string, string>  $query
     * @return string
     */
    private function addressOf(ProjectPluginResource $choice, array $query = []): string
    {
        return route('plugins.dashboards.show', [$choice->projectId, $choice->pluginId, ...$query]);
    }
}
