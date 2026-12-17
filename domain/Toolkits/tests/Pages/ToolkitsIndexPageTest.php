<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Inertia\Testing\AssertableInertia;
use Override;

#[PageTest(ToolkitsIndexPage::class)]
final class ToolkitsIndexPageTest extends EngineTestCase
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

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Researcher')
            ->where('results.items.0.line', 'Python, Search')
            ->where('results.items.0.mark', 'busy')
            ->where('results.items.0.href', route('toolkits.images.show', $profile->id))
            ->where('landing.sections.0.lines', fn ($lines): bool => collect($lines)->pluck('text')->contains('Reviewer'))
            ->where('frame.views.0.isCurrent', true)
            ->where('frame.views.1.href', route('toolkits.catalogue')));
    }

    public function test_a_search_finds_an_image_by_its_profile_or_a_toolkit(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $profile = $this->profile(['name' => 'Researcher']);

        $this->saveKits($profile, 0, ['search@1']);

        $this->get(route('toolkits.index', ['search' => 'research']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->get(route('toolkits.index', ['search' => 'SEARCH']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->get(route('toolkits.index', ['search' => 'python']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }
}
