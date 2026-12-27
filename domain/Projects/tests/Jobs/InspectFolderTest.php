<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InspectFolder::class)]
final class InspectFolderTest extends EngineTestCase
{
    use SeedsStorage;

    private const string IDENTITY = 'identity 2049:131072';

    private SeenDocker $docker;

    public function test_a_good_folder_is_ready_and_keeps_its_identity(): void
    {
        $project = $this->project();

        $this->docker->output = self::IDENTITY."\n";

        $storage = $this->inspect($project);

        $this->assertSame(ProjectStorageStatus::Ready, $storage->status);
        $this->assertSame('2049:131072', $storage->identity->get());
        $this->assertTrue($this->docker->startedContainers[0]->mounts[0]->isReadOnly);

        $actual = $this->docker->startedContainers[0]->environment->valueOf('SHOWN_FOLDER')->get();

        $this->assertSame(
            '/projects/atlas',
            $actual,
        );
    }

    public function test_a_folder_that_is_gone_is_left_alone(): void
    {
        $project = $this->project();

        $inspected = count($this->docker->startedContainers);

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectFolder($project->id, (string) Str::ulid()));

        $this->assertCount($inspected, $this->docker->startedContainers);
    }

    public function test_each_fault_shows_the_sentence_of_its_type(): void
    {
        $project = $this->project();

        $this->docker->output = self::IDENTITY."\nfault outside_git /elsewhere/.git/worktrees/atlas\nfault name_clash /folder/Readme /folder/README\n";

        $storage = $this->inspect($project);

        $this->assertSame(ProjectStorageStatus::Refused, $storage->status);

        $this->assertStringContainsString(
            __('projects.folder_check.outside_git', ['folder' => '/elsewhere/.git/worktrees/atlas']),
            $storage->note->get(),
        );

        $this->assertStringContainsString(__('projects.folder_check.name_clash', [
            'first' => '/folder/Readme',
            'second' => '/folder/README',
        ]), $storage->note->get());
    }

    public function test_a_folder_docker_does_not_share_names_the_setting(): void
    {
        $project = $this->project();

        $this->docker->missingSources = ['/projects/atlas'];

        $storage = $this->inspect($project);

        $this->assertSame(
            __('projects.folder_check.refused_by_docker', ['folder' => '/projects/atlas']),
            $storage->note->get(),
        );
    }

    public function test_a_slow_disk_is_still_being_checked(): void
    {
        $project = $this->project();

        $this->docker->exitCode = 124;

        $storage = $this->inspect($project);

        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->status);
        $this->assertSame(__('projects.folder_check.slow'), $storage->note->get());
    }

    public function test_an_inspection_still_running_when_its_time_is_up_is_slow(): void
    {
        $project = $this->project();

        $this->docker->isStillRunning = true;

        $storage = $this->inspect($project);

        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->status);
        $this->assertSame(__('projects.folder_check.slow'), $storage->note->get());
    }

    public function test_another_folder_at_the_same_path_is_changed_until_confirmed(): void
    {
        $project = $this->project();

        $this->docker->output = self::IDENTITY."\n";

        $this->inspect($project);

        $this->docker->output = "identity 2049:999999\n";

        $storage = $this->inspect($project);

        $this->assertSame(ProjectStorageStatus::Changed, $storage->status);
        $this->assertSame(__('projects.folder_check.replaced'), $storage->note->get());
    }

    public function test_the_script_finds_a_link_a_git_folder_elsewhere_and_two_clashing_names_without_writing(): void
    {
        $home = sys_get_temp_dir().'/check-'.Str::random(8);
        $folder = "{$home}/atlas";

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/.git", "gitdir: /elsewhere/.git/worktrees/atlas\n");
        File::put("{$folder}/Readme", 'a');
        File::put("{$folder}/README", 'b');

        symlink($folder, "{$home}/linked");

        $script = base_path('domain/Projects/resources/folder-check/check.sh');

        $environment = [
            'FOLDER' => "{$home}/linked",
            'SHOWN_FOLDER' => '/srv/work/atlas',
        ];

        $result = Process::env($environment)->run(['sh', $script])->throw();

        $this->assertStringContainsString(implode(' ', ['fault', 'link', realpath($folder)]), $result->output());

        $this->assertStringContainsString(implode(' ', [
            'fault',
            'outside_git',
            '/elsewhere/.git/worktrees/atlas',
        ]), $result->output());

        $this->assertStringContainsString(implode(' ', ['fault', 'name_clash', '/srv/work/atlas/']), $result->output());
        $this->assertSame(['.git', 'README', 'Readme'], array_values(array_diff(scandir($folder), ['.', '..'])));
    }

    public function test_a_check_that_breaks_off_leaves_the_folder_not_checked_and_says_so(): void
    {
        $project = $this->project();
        $storage = $project->getFolderStorage();
        $job = new InspectFolder($project->id, $storage->id);

        $job->failed();

        $this->assertSame('long', $job->connection);
        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->fresh()->status);
        $this->assertSame(__('projects.folder_check.broke_off'), $storage->fresh()->note->get());
    }

    /**
     * A project with its folder in the shared projects folder, on the agents' Docker.
     */
    private function project(): Project
    {
        config(['projects.host_folder' => '/projects']);

        $this->actor();

        $this->docker = $this->agentsDocker();

        return $this->projectIn('/projects/atlas');
    }

    /**
     * The project's folder after a check.
     */
    private function inspect(Project $project): ProjectStorage
    {
        $storage = $project->getFolderStorage();

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectFolder($project->id, $storage->id));

        return $storage->fresh();
    }
}
