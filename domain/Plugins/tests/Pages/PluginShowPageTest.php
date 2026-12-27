<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use App\Engine\Docker\Contracts\DockerService;
use App\Http\Live\LiveGroup;
use App\Http\Menus\ContextMenuRegistry;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Events\PluginReleaseStaged;
use Domain\Plugins\Http\Pages\PluginShowPage;
use Domain\Plugins\Jobs\CheckPluginUpdate;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\PageTest;

#[PageTest(PluginShowPage::class)]
final class PluginShowPageTest extends PluginPageTestCase
{
    use StagesPluginReleases;

    private const string REPOSITORY = 'https://git.example/plugin.git';

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private SeenDocker $git;

    private string $fetchedRevision;

    public function test_the_page_and_list_menu_offer_the_same_dangerous_action_for_a_folder_plugin(): void
    {
        $release = $this->stagedImport('1.0.0');
        $page = $this->get(route('plugins.show', $release->pluginId));
        $list = $this->get(route('plugins.index'));
        $mark = $page->inertiaProps('plugin.contextMenu.mark');

        $this->assertSame($list->inertiaProps('results.items.0.contextMenu.mark'), $mark);

        $reply = $this->app->make(ContextMenuRegistry::class)->replyTo('test-menu', $mark, $this->owner);
        $groups = $reply->menu->get()->toArray()['groups'];
        $item = $groups[array_key_last($groups)]['items'][0];

        $this->assertTrue($item['dangerous']);
        $this->assertNotEmpty($item['action']['page']['href']);
        $this->assertNotEmpty($item['action']['page']['confirm']);
        $this->assertNotEmpty($item['action']['page']['confirmLine']);
    }

    #[TestWith(['1.0.0'])]
    #[TestWith(['legacy'])]
    public function test_a_new_version_is_staged_from_the_original_source_without_approval_or_a_second_job(
        string $installedVersion,
    ): void {
        $plugin = $this->installedGitPlugin($installedVersion);

        $this->gitPrints([
            self::COMMIT."\trefs/tags/v3.0.0-rc.1",
            self::COMMIT."\trefs/tags/nightly",
            self::COMMIT."\trefs/tags/v2.0.0",
            "result\ttags",
        ], $this->packageOutput('2.0.0'), 'refs/tags/v2.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $href = $this->updateHref($plugin);

        $this->post($href)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($href)->assertRedirect()->assertSessionHasNoErrors();

        Queue::assertPushed(CheckPluginUpdate::class, 1);
        $this->assertSame(1, $plugin->releases()->count());

        $checking = $this->get(route('plugins.show', $plugin->id));

        $this->assertTrue($checking->inertiaProps('plugin.updateCheck.isChecking'));
        $this->assertNull($checking->inertiaProps('plugin.updateCheck.label'));
        $this->assertNull($checking->inertiaProps('plugin.updateCheck.checkedAt'));

        $this->finishQueuedCheck();

        $release = $plugin->releases()->forVersion('2.0.0')->sole();

        $this->assertTrue($release->isStaged());
        $this->assertSame(0, $plugin->projectPlugins()->count());
        $this->assertSame(PluginUpdateStatus::Ready, $plugin->refresh()->updateStatus()->get());

        $ready = $this->get(route('plugins.show', $plugin->id));

        $this->assertSame('2.0.0', $ready->inertiaProps('plugin.waiting.name'));
        $this->assertNull($ready->inertiaProps('plugin.updateCheck.label'));
        $this->assertNull($ready->inertiaProps('plugin.updateCheck.checkedAt'));
    }

    #[TestWith(["result\ttags", PluginUpdateStatus::UpToDate])]
    #[TestWith(["result\tunreachable", PluginUpdateStatus::Unreachable])]
    public function test_a_source_with_no_update_or_no_connection_leaves_the_release_alone(
        string $output,
        PluginUpdateStatus $status,
    ): void {
        $plugin = $this->installedGitPlugin('1.0.0');

        $this->gitPrints([$output], '');

        Queue::fake([CheckPluginUpdate::class]);

        $this->post($this->updateHref($plugin))->assertRedirect();
        $this->finishQueuedCheck();

        $this->assertSame($status, $plugin->refresh()->updateStatus()->get());
        $this->assertTrue($plugin->updateCheckedAt()->isDefined());
        $this->assertSame(1, $plugin->releases()->count());
    }

    public function test_a_plugin_that_uses_a_pre_release_can_see_a_newer_pre_release(): void
    {
        $plugin = $this->installedGitPlugin('1.0.0-rc.1');

        $this->gitPrints([
            self::COMMIT."\trefs/tags/v1.0.0-rc.2",
            self::COMMIT."\trefs/tags/v1.0.0-rc.10",
            "result\ttags",
        ], $this->packageOutput('1.0.0-rc.10'), 'refs/tags/v1.0.0-rc.10');

        Queue::fake([CheckPluginUpdate::class]);

        $this->post($this->updateHref($plugin))->assertRedirect();
        $this->finishQueuedCheck();

        $this->assertTrue($plugin->releases()->forVersion('1.0.0-rc.10')->sole()->isStaged());
    }

    public function test_a_valid_release_of_a_different_plugin_cannot_be_added_by_an_update(): void
    {
        $plugin = $this->installedGitPlugin('1.0.0');
        $disk = new Filesystem();
        $folders = $disk->directories("{$this->importsRoot}/releases");

        $this->gitPrints([
            self::COMMIT."\trefs/tags/v2.0.0",
            "result\ttags",
        ], $this->packageOutput('2.0.0', 'different-plugin'), 'refs/tags/v2.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $this->post($this->updateHref($plugin))->assertRedirect();
        $this->finishQueuedCheck();

        $this->assertSame(PluginUpdateStatus::Refused, $plugin->refresh()->updateStatus()->get());
        $this->assertFalse(Plugin::query()->named('different-plugin')->exists());
        $this->assertSame(1, $plugin->releases()->count());
        $this->assertSame($folders, $disk->directories("{$this->importsRoot}/releases"));
        $this->assertSame([], $disk->directories("{$this->importsRoot}/releases/staging"));
    }

    public function test_a_built_in_plugin_checks_the_bundled_version_and_refuses_other_users(): void
    {
        $release = $this->stageShipped();
        $plugin = Plugin::query()->findOrFail($release->pluginId);

        Queue::fake([CheckPluginUpdate::class]);

        $this->gitPrints([], '');

        $href = $this->updateHref($plugin);

        $this->assertHiddenFromOthers([], [$href]);
        Queue::assertNotPushed(CheckPluginUpdate::class);

        $this->signIn($this->owner);
        $this->post($href)->assertRedirect();
        $this->finishQueuedCheck();

        $this->assertSame(PluginUpdateStatus::UpToDate, $plugin->refresh()->updateStatus()->get());
        $this->assertSame(1, $plugin->releases()->count());
        $this->assertSame([], $this->git->startedContainers);
    }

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

    public function test_the_page_is_read_again_for_a_change_of_its_own_plugin_and_not_of_another(): void
    {
        $pluginId = $this->approvedImport($this->owner, '1.0.0', ['project.read'])->pluginId;
        $page = $this->get(route('plugins.show', $pluginId))->viewData('page');
        $heard = $page['liveProps']['plugin']['listeners'][0]['events'];

        $this->assertCount(1, array_intersect($heard, $this->namesOfChangeOf($pluginId)));
        $this->assertSame([], array_intersect($heard, $this->namesOfChangeOf('01JAAAAAAAAAAAAAAAAAAAAAAB')));
    }

    /**
     * An approved Git release at the test repository.
     */
    private function installedGitPlugin(string $version): Plugin
    {
        $this->gitPrints([], $this->packageOutput($version));

        $source = StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY, commit: self::COMMIT);
        $release = $this->dispatch(new StagePluginReleaseCommand($source));

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->assertGitRequests();

        return Plugin::query()->findOrFail($release->pluginId);
    }

    /**
     * The launcher output for a plugin with no files beyond its manifest.
     */
    private function packageOutput(string $version, string $key = 'test-plugin'): string
    {
        $manifest = json_encode([
            'key' => $key,
            'version' => $version,
            'manifestVersion' => 1,
            'protocolVersion' => 1,
        ], JSON_THROW_ON_ERROR);

        $encoded = base64_encode($manifest);

        return 'commit'."\t".self::COMMIT."\nfile\tmanifest.json\t{$encoded}\nresult\tstaged\n";
    }

    /**
     * The tag lookup and stage outputs, asserting the recorded address and pinned revision sent to Git.
     *
     * @param  list<string>  $tags
     * @param  string  $output
     * @param  string  $revision
     */
    private function gitPrints(array $tags, string $output, string $revision = ''): void
    {
        $this->git = new SeenDocker();

        $this->git->containerOutputs = $tags === [] ? [$output] : [implode("\n", $tags)."\n", $output];

        $this->fetchedRevision = $revision;

        $this->app->instance(DockerService::class, $this->git);
    }

    /**
     * The Git containers use the installed source and fetch the selected revision without mounting files.
     */
    private function assertGitRequests(): void
    {
        foreach ($this->git->startedContainers as $start) {
            $environment = $start->environment;

            $this->assertSame([], $start->mounts);
            $this->assertSame(self::REPOSITORY, $environment->valueOf('REPOSITORY')->get());

            if (! $environment->has('LIST_TAGS')) {
                $this->assertSame($this->fetchedRevision, $environment->valueOf('REVISION')->get());
                $this->assertSame(self::COMMIT, $environment->valueOf('COMMIT')->get());
            }
        }
    }

    /**
     * The page action that starts a plugin's update check.
     */
    private function updateHref(Plugin $plugin): string
    {
        return $this->get(route('plugins.show', $plugin->id))->inertiaProps('plugin.updateCheck.action.href');
    }

    /**
     * Runs the one update check the queue received.
     */
    private function finishQueuedCheck(): void
    {
        $this->app->call([Queue::pushed(CheckPluginUpdate::class)->sole(), 'handle']);

        $this->assertGitRequests();
    }

    /**
     * The names a page can listen for to be told of a change of the plugin.
     *
     * @return list<string>
     */
    private function namesOfChangeOf(string $pluginId): array
    {
        $names = LiveGroup::broadcastNamesOf(new PluginReleaseStaged($pluginId, 'release'));

        return array_map(static fn (string $name): string => ".{$name}", $names);
    }
}
