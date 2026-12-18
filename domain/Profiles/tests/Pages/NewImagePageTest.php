<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Http\Pages\NewImagePage;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Inertia\Testing\AssertableInertia;
use Override;

#[PageTest(NewImagePage::class)]
final class NewImagePageTest extends EngineTestCase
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

    public function test_a_new_image_offers_only_the_profiles_without_one_and_every_toolkit_over_the_whole_width(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $researcher = $this->profile(['name' => 'Researcher']);
        $reviewer = $this->profile(['name' => 'Reviewer']);

        $this->saveKits($researcher, 0, ['search@1']);

        $this->get(route('profiles.images.create'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.isListHidden', true)
            ->where('newImage.profiles', fn ($profiles): bool => collect($profiles)->pluck('label')->contains('Reviewer')
                && ! collect($profiles)->pluck('label')->contains('Researcher'))
            ->where('newImage.profiles', fn ($profiles): bool => collect($profiles)->pluck('href')
                ->contains(route('profiles.images.show', $reviewer->id)))
            ->where('addable.items', fn ($items): bool => collect($items)->pluck('block.key')->contains('search')));
    }

    public function test_the_images_view_opens_new_image_from_its_first_action(): void
    {
        $this->get(route('profiles.images'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.href', route('profiles.images.create')));
    }
}
