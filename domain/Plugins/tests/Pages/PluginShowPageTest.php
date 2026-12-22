<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginShowPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;

#[PageTest(PluginShowPage::class)]
final class PluginShowPageTest extends PluginPageTestCase
{
    public function test_an_approved_plugin_is_switched_on_for_a_project_from_its_page(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $address = route('plugins.show', $release->pluginId);

        $switch = null;

        $this->get($address)->assertInertia(function (AssertableInertia $page) use ($project, &$switch): void {
            $page->component('plugins/Show')
                ->where('plugin.canTurnOn', true)
                ->where('plugin.projects.0.id', $project->id)
                ->where('plugin.projects.0.isOn', false)
                ->etc();

            $switch = $page->toArray()['props']['plugin']['projects'][0]['switchHref'];
        });

        $this->post($switch)->assertSessionHasNoErrors()->assertRedirect();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('plugin.canTurnOn', false)
            ->where('plugin.projects.0.isOn', true)
            ->where('plugin.releases.0.projects', 1)
            ->etc());
    }

    public function test_an_owner_revokes_a_release_from_the_page_and_nobody_else_can(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $address = route('plugins.show', $release->pluginId);
        $revoke = $this->get($address)->inertiaProps('plugin.releases.0.revokeHref');

        $this->signIn($this->newActor());
        $this->post($revoke);
        $this->signIn($this->owner);

        $this->assertSame('approved', $this->get($address)->inertiaProps('plugin.releases.0.status'));

        $this->post($revoke)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('revoked', $this->get($address)->inertiaProps('plugin.releases.0.status'));
        $this->assertNull($this->get($address)->inertiaProps('plugin.releases.0.revokeHref'));
    }

    public function test_a_new_release_waits_with_the_way_to_its_review(): void
    {
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $second = $this->stagedImport('2.0.0');

        $this->get(route('plugins.show', $first->pluginId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('plugin.version', '1.0.0')
            ->where('plugin.waiting.name', '2.0.0')
            ->where('plugin.waiting.href', route('plugins.releases.show', [$first->pluginId, $second->id]))
            ->etc());
    }

    public function test_a_guessed_plugin_and_a_viewer_who_does_not_own_the_journal_find_nothing(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get('/plugins/01jguessedaaaaaaaaaaaaaaaa')->assertNotFound();

        $this->assertHiddenFromOthers([route('plugins.show', $release->pluginId)]);
    }
}
