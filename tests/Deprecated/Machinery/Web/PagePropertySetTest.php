<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Exceptions\DuplicatePageProperty;
use App\Deprecated\Http\PagePropertySet;
use Tests\Fixtures\PageProperties\NotesPage;
use Tests\Fixtures\PageProperties\NotesPanel;
use Tests\Fixtures\PageProperties\TagsPanel;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A page's props are gathered once: each producer's names are claimed as they come, and a name chosen twice fails
 * at once with both producers and the name.
 */
#[TestsMachinery(PagePropertySet::class)]
final class PagePropertySetTest extends TestCase
{
    public function test_values_from_different_sources_are_kept_together(): void
    {
        $fields = new PagePropertySet();
        $fields->reserve('page', ['heading']);
        $fields->add('panel', ['openNote' => 'Milk']);

        $this->assertSame(['openNote' => 'Milk'], $fields->values());
    }

    public function test_a_name_added_over_a_reserved_one_names_both_sources_and_the_name(): void
    {
        $fields = new PagePropertySet();
        $fields->reserve('page', ['heading']);

        $this->expectExceptionObject(DuplicatePageProperty::between('heading', 'page', 'panel'));

        $fields->add('panel', ['heading' => 'Shopping']);
    }

    public function test_a_page_sends_its_panels_props_beside_its_declared_ones(): void
    {
        $page = new NotesPage('Shopping', $this->registryWith(NotesPanel::class));

        $this->assertSame(['openNote' => 'Milk'], $page->with());
    }

    public function test_two_plugin_panels_choosing_one_name_fail_at_their_first_combination(): void
    {
        $page = new NotesPage('Shopping', $this->registryWith(NotesPanel::class, TagsPanel::class));

        $this->expectExceptionObject(DuplicatePageProperty::between('openNote', NotesPanel::class, TagsPanel::class));

        $page->with();
    }

    /**
     * @param  class-string<NotesPanel|TagsPanel>  ...$panels
     */
    private function registryWith(string ...$panels): ChildPageRegistry
    {
        $registry = new ChildPageRegistry(fn (string $class): object => new $class());

        foreach ($panels as $panel) {
            $registry->addPanel(NotesPage::PANELS, $panel);
        }

        return $registry;
    }
}
