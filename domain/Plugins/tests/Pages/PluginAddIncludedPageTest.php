<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginAddIncludedPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginAddIncludedPage::class)]
final class PluginAddIncludedPageTest extends PluginPageTestCase
{
    public function test_it_lists_the_shipped_packages_and_the_releases_to_review(): void
    {
        $staged = $this->stagedImport('1.0.0');

        $this->get('/plugins/add')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/AddIncluded')
            ->has('ways', 4)
            ->where('included.0.location', 'code-commandments')
            ->where('toReview.0.href', route('plugins.releases.show', [$staged->pluginId, $staged->id]))
            ->etc());
    }

    public function test_every_way_to_add_a_plugin_is_hidden_from_others(): void
    {
        $this->assertHiddenFromOthers(
            ['/plugins/add', '/plugins/add/git', '/plugins/add/folder', '/plugins/add/list'],
        );
    }
}
