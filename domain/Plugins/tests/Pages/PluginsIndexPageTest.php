<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginsIndexPage;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Support\ShippedPackages;
use Illuminate\Filesystem\Filesystem;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;

#[PageTest(PluginsIndexPage::class)]
final class PluginsIndexPageTest extends PluginPageTestCase
{
    public function test_a_journal_without_plugins_offers_what_it_ships(): void
    {
        $shipped = PluginPackage::nameIn(new ShippedPackages(new Filesystem())->all()[0]->manifest);

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Index')
            ->where('isOwner', true)
            ->where('groups', [])
            ->where('included.0.name', $shipped)
            ->where('included.0.isInstalled', false)
            ->etc());
    }

    public function test_a_release_to_approve_stands_first_with_the_way_to_its_review(): void
    {
        $approved = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('groups', 1)
            ->where('groups.0.label', __('plugins.list.installed'))
            ->where('groups.0.plugins.0.version', '1.0.0')
            ->etc());

        $staged = $this->stagedImport('2.0.0');

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('groups.0.label', __('plugins.list.needs_you'))
            ->where(
                'groups.0.plugins.0.step.href',
                route('plugins.releases.show', [$approved->pluginId, $staged->id]),
            )
            ->etc());
    }

    public function test_the_last_check_of_a_plugin_shows_beside_it(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->checkRunOf($this->switchedOnFor($this->projectWithCheckout(), $release), ['state' => 'failed']);

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('groups.0.plugins.0.state.label', __('plugins.states.failed'))
            ->etc());
    }

    public function test_someone_who_does_not_own_the_journal_reads_only_who_does(): void
    {
        $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->signIn($this->newActor());

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('isOwner', false)
            ->where('groups', [])
            ->where('included', [])
            ->where('ownerName', $this->owner->name)
            ->etc());
    }
}
