<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\NamedVolumeRemover;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Http\Menus\ContextMenuRegistry;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Commands\FinishPluginUpdateCheck\FinishPluginUpdateCheckCommand;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PluginDataVolume;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\WholeProjectChecker;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Domain\Tasks\TasksDomain;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DeletePluginCommand::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
final class DeletePluginTest extends PluginPageTestCase
{
    use SeedsReviews;

    public function test_deletion_ends_work_removes_records_and_files_and_allows_the_same_release_again(): void
    {
        Queue::fake([RunDashboard::class, DeleteCheckMemory::class, ReplyToMessage::class]);

        $this->useReviewableRun();

        $this->allowReviews();

        $turn = $this->turnOf($this->startedReview());

        $pluginId = $this->choice->pluginId;
        $installed = PluginRelease::queryUnder(Plugin::query())->findOrFail($this->choice->releaseId)->asResource();
        $project = $this->projectWithCheckout();
        $second = $this->switchedOnFor($project, $installed);
        $running = $this->checkRunOf($second, ['state' => CheckRunState::Running]);

        $this->dispatch(new MakeDashboardCommand($pluginId, $second->id));

        $giveData = GiveFindingsData::new('Repair', $this->owner->actorId(), false, new FindingFilter(), [], []);

        $this->dispatch(new GiveFindingsCommand($pluginId, $this->run->id, $giveData));

        $this->assertDatabaseHas('plugin_finding_tasks', ['plugin_id' => $pluginId]);

        $release = $this->stagedImport('2.0.0');

        $this->dispatch(new RevokePluginReleaseCommand($pluginId, $release->id));

        $received = $this->app->make(ReceivedFileDisk::class);
        $folder = $received->folderOf($running->id);
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);

        $files->put($folder.'/'.ReceivedFileDisk::ARCHIVE, 'archive');

        $releases = $this->app->make(PluginReleaseDisk::class);

        $this->assertTrue($releases->holds($installed->digest));

        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $this->recordEvents();

        $page = route('plugins.show', $pluginId);
        $href = $this->deleteHref($page);

        $this->from($page)->post($href)->assertRedirect(route('plugins.index'));

        $this->assertRaised(PluginCheckEnded::class, static function (PluginCheckEnded $event) use ($running): bool {
            return $event->runId === $running->id && $event->state->is(CheckRunState::Cancelled);
        });

        $this->assertTrue($turn->refresh()->is_stop_requested);
        $this->assertDatabaseMissing('plugins', ['id' => $pluginId]);
        $this->assertDatabaseMissing('plugin_findings', ['run_id' => $this->run->id]);

        foreach ([
            'project_plugins',
            'plugin_releases',
            'plugin_check_runs',
            'plugin_finding_tasks',
            'plugin_reviews',
            'plugin_dashboards',
        ] as $table) {
            $this->assertDatabaseMissing($table, ['plugin_id' => $pluginId]);
        }

        $this->assertFalse($files->isDirectory($folder));
        $this->assertFalse($releases->holds($installed->digest));
        $this->assertFalse($releases->holds($release->digest));
        $this->assertCount(1, $docker->startedContainers);

        $started = $docker->startedContainers[0];

        $this->assertSame('journal-plugin-kept', $started->image);
        $this->assertSame('kept', $started->environment->valueOf('REMOVE')->get());
        Queue::assertPushed(DeleteCheckMemory::class, 2);

        $this->deleteCheckMemories($docker, $this->choice->projectId, $project->id);

        $sourceData = StagePluginReleaseData::new(PluginSourceType::Folder, '2.0.0');
        $new = $this->dispatch(new StagePluginReleaseCommand($sourceData));
        $approved = $this->dispatch(new ApprovePluginReleaseCommand($new->pluginId, $new->id, $new->digest));
        $choice = $this->switchedOnFor($project, $approved);

        $this->assertNotSame($pluginId, $new->pluginId);
        $this->assertSame($release->digest, $approved->digest);
        $this->assertSame($approved->id, $choice->releaseId);
        $this->assertSame(1, $choice->grantRevision);
    }

    public function test_another_user_and_an_agent_cannot_delete_a_plugin(): void
    {
        $release = $this->stagedImport('1.0.0');
        $page = route('plugins.show', $release->pluginId);
        $href = $this->deleteHref($page);

        $this->assertHiddenFromOthers([$page], [$href]);

        $command = new DeletePluginCommand($release->pluginId);

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch($command)),
            PluginRefused::class,
        );

        $this->assertDatabaseHas('plugins', ['id' => $release->pluginId]);
    }

    public function test_an_update_result_for_a_deleted_plugin_keeps_nothing(): void
    {
        $release = $this->stagedImport('1.0.0');

        $this->dispatch(new DeletePluginCommand($release->pluginId));

        $pluginId = new Some($release->pluginId);
        $command = new FinishPluginUpdateCheckCommand('finished-check', PluginUpdateStatus::Ready, $pluginId);

        $this->dispatch($command);

        $this->assertDatabaseMissing('plugins', ['id' => $release->pluginId]);
    }

    /**
     * The address of the Delete action offered in the record's menu.
     */
    private function deleteHref(string $page): string
    {
        $mark = $this->get($page)->inertiaProps('plugin.contextMenu.mark');
        $reply = $this->app->make(ContextMenuRegistry::class)->replyTo('test-menu', $mark, $this->owner);
        $groups = $reply->menu->get()->toArray()['groups'];

        return $groups[array_key_last($groups)]['items'][0]['action']['page']['href'];
    }

    /**
     * The queued cleanup removes the checker volume of each project.
     */
    private function deleteCheckMemories(SeenDocker $docker, string ...$projectIds): void
    {
        foreach ($projectIds as $projectId) {
            $name = WholeProjectChecker::memoryOf($projectId)->name;

            $docker->volumes[] = new VolumeInspection($name, '2026-12-26T20:00:00Z');

            $dataName = PluginDataVolume::of($projectId, 'imported')->name;

            $docker->volumes[] = new VolumeInspection($dataName, '2026-12-26T20:00:00Z');
        }

        $volumes = new NamedVolumeRemover($docker);

        foreach (Queue::pushed(DeleteCheckMemory::class) as $job) {
            $job->handle($volumes);
        }

        $this->assertSame([], $docker->volumes);
    }
}
