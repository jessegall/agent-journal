<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use Closure;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ToolkitEntryShowPage::class)]
final class ToolkitEntryShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;

    /**
     * The name the shipped catalogue gives the web development toolkit.
     */
    private const string WEB_DEVELOPMENT = 'Web development';

    use CountsDatabaseQueries;
    use SeedsToolkitEntries;
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_a_toolkit_shows_the_toolkits_in_it_and_that_the_journal_ships_it(): void
    {
        $this->get($this->addressOf('web-development'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', self::WEB_DEVELOPMENT)
            ->where('reader.subtitle', __('toolkits.reader.about_shipped'))
            ->where('reader.foldedFacts', __('toolkits.reader.details'))
            ->where('reader.fields.0.value', 'web-development')
            ->where('reader.fields.1.value', '1')
            ->where('reader.sections.0.title', __('toolkits.reader.includes'))
            ->where('reader.sections.0.lines.0.href', $this->addressOf('javascript'))
            ->where('reader.sections.0.lines.1.line', 'curl, jq, git')
            ->where('reader.sections.1.lines.0.text', __('toolkits.reader.images_none')));
    }

    public function test_a_toolkit_shows_twenty_images_and_counts_the_rest(): void
    {
        foreach (range(1, 23) as $number) {
            $name = sprintf('Image %02d', $number);

            $this->createImage($name, ['web-development']);
        }

        $address = $this->addressOf('web-development');

        $show = fn () => $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.count', 23)
            ->has('reader.sections.1.lines', 21)
            ->where('reader.sections.1.lines.0.text', 'Image 01')
            ->where('reader.sections.1.lines.19.text', 'Image 20')
            ->where('reader.sections.1.lines.20.text', trans_choice('toolkits.reader.images_more', 3)));

        $queries = $this->queriesOn('toolkit_images', $show);

        $listed = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, 'select "id", "name", "status"'),
        );

        $this->assertCount(1, $listed);
        $this->assertStringContainsString('limit 20', (string) reset($listed));
    }

    public function test_removing_a_toolkit_from_its_page_ends_at_the_list(): void
    {
        $toolkit = $this->createEntry('my-tools', $this->kitValue(['rg@1']));
        $address = $this->addressOf('my-tools');

        $this->from($address)
            ->post("/actions/ArchiveToolkitEntryCommand/{$toolkit->id}", ['version' => 1])
            ->assertRedirect(Str::before($address, "/{$toolkit->id}"));
    }

    public function test_a_toolkit_shows_its_tools(): void
    {
        $this->importCatalogue('two-steps');

        $this->get($this->addressOf('demo-kit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('toolkits.reader.tools'))
            ->has('reader.factSections.0.lines.0.href'));
    }

    public function test_a_toolkit_is_copied_and_edited_or_removed_only_when_it_was_made_here(): void
    {
        $this->createEntry('mine', $this->kitValue(['python@1']));

        $this->get($this->addressOf('search'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.2.items', [])
                    ->where('groups.0.items', $this->hasLabels([__('core.frontend.words.copy')]))
            )));

        $this->get($this->addressOf('mine'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', __('toolkits.reader.about_local'))
            ->where('reader.contextMenu.mark', $this->opensMenu(
                fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items', $this->hasLabels([
                        __('core.frontend.words.copy'),
                        __('core.frontend.words.edit'),
                    ]))
                    ->where('groups.2.items', $this->hasLabels([__('core.frontend.words.remove')]))
            )));
    }

    public function test_a_step_shows_its_platforms_its_recipe_and_the_tools_it_brings(): void
    {
        $this->get($this->addressOf('python-runtime'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.2.value', '/opt/programs/python-runtime')
            ->where('reader.fields.3.value', 'linux/amd64, linux/arm64')
            ->where('reader.fields.4.value', __('toolkits.reader.needs_nothing'))
            ->has('reader.bodyHtml')
            ->where('reader.sections.0.title', __('toolkits.reader.downloads'))
            ->has('reader.sections.0.lines', 2)
            ->has('reader.sections.1.lines', 2));
    }

    public function test_a_toolkit_that_holds_a_retired_tool_still_opens_with_that_tool_unlinked(): void
    {
        $this->importCatalogue('two-steps');
        $this->createEntry('mine', $this->kitValue(['extra@1']));
        $this->importCatalogue('first');

        $this->get($this->addressOf('mine'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.lines.0.text', 'Extra')
            ->missing('reader.sections.0.lines.0.href'));
    }

    public function test_an_entry_that_is_not_in_the_catalogue_is_not_found(): void
    {
        $this->importCatalogue('first');

        $this->withExceptionHandling()->get($this->addressOf('search'))->assertNotFound();
    }

    /**
     * The address of the entry of the key.
     */
    private function addressOf(string $key): string
    {
        return ToolkitListFilter::addressOf($this->entryWithKey($key));
    }

    /**
     * Whether the items of a menu have exactly the labels, in their order.
     *
     * @param  list<string>  $labels
     * @return Closure(mixed): bool
     */
    private function hasLabels(array $labels): Closure
    {
        return static fn (mixed $items): bool => collect($items)->pluck('label')->all() === $labels;
    }
}
