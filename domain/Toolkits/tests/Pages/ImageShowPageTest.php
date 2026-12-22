<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Http\Pages\ImageShowPage;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ImageShowPage::class)]
final class ImageShowPageTest extends EngineTestCase
{
    use SeedsToolkitImages;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_the_image_shows_beside_the_list_with_its_toolkits_and_the_catalogue_by_group(): void
    {
        $image = $this->createImage('Web tools', ['php-toolkit']);

        $this->get(route('toolkits.images.show', $image->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $image->id)
            ->where('frame.slotComponent.path', 'components/image/ImageEditor')
            ->where('results.items.0.label', 'Web tools')
            ->where('image.name', 'Web tools')
            ->where('image.state.label', __('toolkits.image_states.not_built'))
            ->where('image.facts', __('toolkits.images_page.not_built'))
            ->where('image.usedBy', [])
            ->where('image.toolkits.0.key', 'php-toolkit')
            ->where('image.toolkits.0.commands', 'php  composer')
            ->where('image.changes', [__('toolkits.images_page.added', ['name' => 'PHP'])])
            ->where('image.canBuild', true)
            ->where('image.updateHref', ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id))
            ->where('image.buildHref', ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id))
            ->where('image.catalogue', static function (Collection $groups): bool {
                $labels = $groups->pluck('label')->all();
                $php = collect($groups->first()['toolkits'])->firstWhere('key', 'php-toolkit');

                return $labels === [
                    __('toolkits.groups.languages'),
                    __('toolkits.groups.databases'),
                    __('toolkits.groups.cloud'),
                    __('toolkits.groups.build'),
                    __('toolkits.groups.containers'),
                ] && $php['isAdded'] === true;
            })
            ->etc());
    }

    public function test_new_image_makes_an_image_and_opens_it(): void
    {
        $values = ['name' => __('toolkits.images_page.new_name')];

        $response = $this->post(ReaderActionAddress::withoutRecord(CreateToolkitImageCommand::class, $values));

        $image = ToolkitImage::query()->sole();

        $response->assertRedirect(route('toolkits.images.show', $image->id));
        $this->assertSame(__('toolkits.images_page.new_name'), $image->name);
    }

    public function test_a_change_posted_from_the_page_saves_the_toolkits_without_a_build(): void
    {
        $image = $this->createImage('Web tools');

        $this->post(ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id), [
            'toolkits' => ['search', 'json-and-yaml'],
        ]);

        $this->assertSame(['search', 'json-and-yaml'], $this->storedImage($image)->toolkits);
        $this->assertTrue($this->storedImage($image)->build_digest->isEmpty());
    }
}
