<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginProjectPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;

#[PageTest(PluginProjectPage::class)]
final class PluginProjectPageTest extends PluginPageTestCase
{
    public function test_a_project_the_plugin_was_never_on_for_can_only_switch_it_on(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->get(route('plugins.projects.show', [$release->pluginId, $project->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('plugins/Project')
                ->where('choice.isOn', false)
                ->where('choice.settings.href', null)
                ->where('choice.startHref', null)
                ->whereNot('choice.switchHref', null)
                ->etc());
    }

    public function test_it_shows_the_settings_with_their_defaults_the_last_checks_and_the_access(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], self::CHECKS);
        $choice = $this->switchedOnFor($project, $release);
        $run = $this->checkRunOf($choice, ['state' => 'passed']);

        $this->get(route('plugins.projects.show', [$release->pluginId, $project->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('choice.isOn', true)
                ->where('choice.settings.fields.0.key', 'level')
                ->where('choice.settings.fields.0.value', 'low')
                ->where('choice.settings.fields.0.choices', ['low', 'high'])
                ->where('choice.settings.fields.1.value', false)
                ->where('choice.runs.0.href', route('plugins.checks.show', [$release->pluginId, $run->id]))
                ->has('choice.access.checkouts', 1)
                ->whereNot('choice.startHref', null)
                ->etc());
    }

    public function test_the_owner_of_the_project_reads_it_once_allowed_without_the_rest_of_the_plugin(): void
    {
        $manager = $this->newActor();

        $this->signIn($manager);

        $project = $this->projectWithCheckout();

        $this->signIn($this->owner);

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->switchedOnFor($project, $release);

        $address = route('plugins.projects.show', [$release->pluginId, $project->id]);
        $allow = $this->get($address)->inertiaProps('choice.access.accessHref');

        $this->signIn($manager);
        $this->get($address)->assertNotFound();
        $this->post($allow, ['managersMayUpdate' => true]);
        $this->get($address)->assertNotFound();

        $this->signIn($this->owner);
        $this->post($allow, ['managersMayUpdate' => true])->assertRedirect();

        $this->signIn($manager);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('breadcrumbs', [])
            ->where('choice.access', null)
            ->where('choice.switchHref', null)
            ->where('choice.startHref', null)
            ->where('choice.runs', [])
            ->etc());
    }

    public function test_a_guessed_project_and_a_viewer_who_does_not_own_the_journal_find_nothing(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get("/plugins/{$release->pluginId}/projects/01jguessedaaaaaaaaaaaaaaaa")->assertNotFound();

        $this->assertHiddenFromOthers([route('plugins.projects.show', [$release->pluginId, $project->id])]);
    }
}
