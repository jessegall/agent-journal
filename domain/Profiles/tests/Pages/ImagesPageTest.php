<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Profiles\Http\Pages\ImagesPage;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;

#[PageTest(ImagesPage::class)]
final class ImagesPageTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;
    use VerifiesArchives;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_a_row_shows_each_image_with_its_toolkits_and_state_and_profiles_without_one_stand_beside(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $profile = $this->profile(['name' => 'Researcher']);

        $this->profile(['name' => 'Reviewer']);

        $this->saveKits($profile, 0, ['python-toolkit@1', 'search@1']);

        $toolkitLine = implode(', ', ['Python', 'Search']);

        $this->get(route('profiles.images'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Researcher')
            ->where('results.items.0.line', $toolkitLine)
            ->where('results.items.0.mark', 'busy')
            ->where('results.items.0.href', route('profiles.images.show', $profile->id))
            ->where('landing.sections.0.lines', fn ($lines): bool => collect($lines)->pluck('text')->contains('Reviewer'))
            ->where('frame.views.0.isCurrent', true)
            ->where('frame.views.0.count', 1)
            ->where('frame.views.0.icon', Icon::Layers->value)
            ->where('frame.views.1.href', route('toolkits.index'))
            ->where('frame.views.2.href', route('toolkits.tools'))
            ->where('frame.actions.primary.label', __('profiles.images.new_image'))
            ->where('landing.line', __('profiles.images.tab_line'))
            ->where('landing.ways', fn ($ways): bool => collect($ways)->pluck('title')->all() === [
                __('profiles.images.new_image'),
                __('toolkits.actions.create'),
                __('toolkits.actions.new_tool'),
            ]));
    }

    public function test_the_builds_of_every_image_on_the_page_are_read_at_once(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $this->saveKits($this->profile(['name' => 'Researcher']), 0, ['python-toolkit@1']);
        $this->saveKits($this->profile(['name' => 'Reviewer']), 0, ['search@1']);

        DB::enableQueryLog();

        $this->get(route('profiles.images'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->where('results.items.0.label', 'Reviewer')
            ->where('results.items.0.mark', 'busy')
            ->where('results.items.1.label', 'Researcher')
            ->where('results.items.1.mark', 'busy'));

        $reads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "toolkit_builds"'),
        );

        $this->assertCount(1, $reads);
    }

    public function test_a_search_finds_an_image_by_its_profile_or_a_toolkit(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $profile = $this->profile(['name' => 'Researcher']);

        $this->profile(['name' => 'Research lead without toolkits']);

        $this->saveKits($profile, 0, ['search@1']);

        $this->get(route('profiles.images', ['search' => 'research']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->get(route('profiles.images', ['search' => 'SEARCH']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->get(route('profiles.images', ['search' => 'python']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }
}
