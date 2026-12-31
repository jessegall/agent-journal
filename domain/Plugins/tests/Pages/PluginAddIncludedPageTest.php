<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Http\Pages\PluginAddIncludedPage;
use Domain\Plugins\Tests\Support\ListsIncludedPlugins;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginAddIncludedPage::class)]
final class PluginAddIncludedPageTest extends PluginPageTestCase
{
    use ListsIncludedPlugins;

    public function test_it_lists_the_included_plugins_and_the_releases_to_review(): void
    {
        $this->includes();

        $staged = $this->stagedImport('1.0.0');

        $this->get('/plugins/add')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/AddIncluded')
            ->has('ways', 4)
            ->where('listing.offers.0.location', 'line-counter')
            ->where('listing.offers.0.source', PluginSourceType::Shipped->value)
            ->where('listing.refusal', null)
            ->where('toReview.0.href', route('plugins.releases.show', [$staged->pluginId, $staged->id]))
            ->etc());
    }

    public function test_a_list_that_cannot_be_reached_is_said_in_one_line(): void
    {
        $this->cannotReachIncluded();

        $this->get('/plugins/add')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('listing.offers', [])
            ->where('listing.refusal.title', __('plugins.refusals.unreachable'))
            ->where('listing.refusal.detail', 'plugins.example')
            ->etc());
    }

    public function test_every_way_to_add_a_plugin_is_hidden_from_others(): void
    {
        $this->assertHiddenFromOthers(
            ['/plugins/add', '/plugins/add/git', '/plugins/add/folder', '/plugins/add/list'],
        );
    }
}
