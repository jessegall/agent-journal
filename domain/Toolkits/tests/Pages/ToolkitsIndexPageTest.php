<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Inertia\Testing\AssertableInertia;

#[PageTest(ToolkitsIndexPage::class)]
final class ToolkitsIndexPageTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->dispatch(new ImportToolkitCatalogCommand());
    }

    public function test_the_menu_offers_the_catalogue(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.current.0', 'toolkits.index'));
    }

    public function test_the_shipped_kits_show_by_name_with_what_each_holds_and_how_many_entries_a_filter_has(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('toolkits.title'))
            ->where('results.items', $this->hasLines([
                'JavaScript' => 'node, npm, npx',
                'Python' => 'python, python3, pip, pip3',
                'Search' => 'rg, fd',
                'Web basics' => 'curl, jq, git',
                'Web development' => 'curl, jq, git, node, npm, npx',
            ]))
            ->where('results.items.0.icon', Icon::Toolkit->value)
            ->where('filters.choices.0.count', 5)
            ->where('filters.choices.1.count', 10)
            ->where('filters.choices.2.count', 0)
            ->where('results.items', fn ($items): bool => collect($items)->pluck('usage', 'label')->all() === [
                'JavaScript' => __('toolkits.usage.base'),
                'Python' => trans_choice('toolkits.usage.images', 0),
                'Search' => trans_choice('toolkits.usage.images', 0),
                'Web basics' => __('toolkits.usage.base'),
                'Web development' => __('toolkits.usage.base'),
            ]));
    }

    public function test_a_search_finds_an_entry_by_its_name_or_key_in_any_case_and_keeps_the_filter(): void
    {
        $this->get(route('toolkits.index', ['search' => 'PYTHON']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Python'));
        $this->get(route('toolkits.index', ['search' => 'python-toolkit']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));
        $this->get(route('toolkits.index', ['filter' => 'tools', 'search' => 'python']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.line', 'python, python3')
            ->where('results.items.0.href', fn (string $href): bool => str_ends_with($href, '?filter=tools&search=python'))
            ->where('filters.listHref', route('toolkits.index').'?filter=tools&search=python'));
    }

    public function test_the_local_filter_shows_every_type_made_here_and_hides_what_shipped(): void
    {
        $this->seedSearchCopy();

        $this->get(route('toolkits.index', ['filter' => 'local']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', $this->hasLines([
                'My-kit' => 'jq, rg, fd',
                'My-tool' => 'jq',
            ]))
            ->where('results.items.1.icon', Icon::Terminal->value));
    }

    public function test_a_card_shows_each_image_with_its_toolkits_its_state_and_the_way_to_it(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $profile = $this->profile(['name' => 'Researcher']);

        $this->profile(['name' => 'Reviewer']);
        $this->saveKits($profile, 0, ['python-toolkit@1', 'search@1']);

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('overview.images', fn ($images): bool => collect($images)->pluck('toolkits', 'name')->all() === [
                'Reviewer' => [],
                'Researcher' => ['Python', 'Search'],
            ])
            ->where('overview.images.0.state.label', __('toolkits.states.ready'))
            ->where('overview.images.1.state.label', __('toolkits.states.queued'))
            ->where('overview.images.1.href', route('toolkits.images.show', $profile->id))
            ->where('results.items.1.usage', trans_choice('toolkits.usage.images', 1)));
    }

    /**
     * Makes a local kit of the shipped Search kit and a local tool.
     */
    private function seedSearchCopy(): void
    {
        $this->seedStep('my-files');
        $this->createEntry('my-tool', 'tool', $this->toolValue('my-files', ['jq']));
        $this->createEntry('my-kit', 'toolkit', $this->kitValue(['my-tool@1'], ['search@1']));
    }

    /**
     * Whether the items are exactly these names, each with its line.
     *
     * @param  array<string, string>  $lines
     */
    private function hasLines(array $lines): callable
    {
        return static fn ($items): bool => collect($items)->pluck('line', 'label')->all() === $lines;
    }
}
