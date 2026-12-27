<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginsIndexPage;
use Domain\Plugins\Support\ShippedPackages;
use Illuminate\Filesystem\Filesystem;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginsIndexPage::class)]
final class PluginsIndexPageTest extends PluginPageTestCase
{
    public function test_a_journal_without_plugins_offers_what_it_ships(): void
    {
        $shipped = new ShippedPackages(new Filesystem())->all()[0]->manifest->name;

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Index')
            ->where('isOwner', true)
            ->where('results.items', [])
            ->where('results.isBlank', true)
            ->where('included.0.name', $shipped)
            ->where('included.0.isInstalled', false)
            ->etc());
    }

    public function test_a_release_to_approve_stands_first_with_the_way_to_its_review(): void
    {
        $approved = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 1)
            ->where('results.sections.0.label', __('plugins.list.installed'))
            ->where('results.items.0.section', 'installed')
            ->where('results.items.0.version', '1.0.0')
            ->etc());

        $staged = $this->stagedImport('2.0.0');

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 1)
            ->where('results.sections.0.label', __('plugins.list.needs_you'))
            ->where('results.sections.0.total', 1)
            ->where('results.items.0.section', 'needs_you')
            ->where(
                'results.items.0.step.href',
                route('plugins.releases.show', [$approved->pluginId, $staged->id]),
            )
            ->etc());
    }

    public function test_the_last_check_of_a_plugin_shows_beside_it(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->checkRunOf($this->switchedOnFor($this->projectWithCheckout(), $release), ['state' => 'failed']);

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.state.label', __('plugins.states.failed'))
            ->etc());
    }

    public function test_a_search_and_a_filter_keep_the_plugins_that_fit_and_count_only_those(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], ['name' => 'House rules']);

        $this->assertListed(['House rules'], '/plugins?search=house');
        $this->assertListed(['House rules'], '/plugins?search=IMPORT');
        $this->assertListed([], '/plugins?search=nothing');
        $this->assertListed(['House rules'], '/plugins?filter=unused');
        $this->assertListed([], '/plugins?filter=in_use');

        $this->switchedOnFor($this->projectWithCheckout(), $release);

        $this->assertListed(['House rules'], '/plugins?filter=in_use');
        $this->assertListed([], '/plugins?filter=unused');
    }

    public function test_someone_who_does_not_own_the_journal_reads_only_who_does(): void
    {
        $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->signIn($this->newActor());

        $this->get('/plugins')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('isOwner', false)
            ->where('results.items', [])
            ->where('results.isBlank', true)
            ->where('included', [])
            ->where('ownerName', $this->owner->name)
            ->etc());
    }

    /**
     * Checks that the address lists the plugins with the names, and counts as many in its sections.
     *
     * @param  list<string>  $names
     * @param  string  $address
     */
    private function assertListed(array $names, string $address): void
    {
        $results = $this->get($address)->inertiaProps('results');

        $this->assertSame($names, array_column($results['items'], 'label'));
        $this->assertSame(count($names), array_sum(array_column($results['sections'], 'total')));
        $this->assertFalse($results['isBlank']);
    }
}
