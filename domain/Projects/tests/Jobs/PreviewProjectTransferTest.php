<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreviewProjectTransfer::class)]
final class PreviewProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string LIST_SCRIPT = 'domain/Projects/resources/file-list/list.sh';

    private const string FOLDERS_SCRIPT = 'domain/Projects/tests/Support/scripts/transfer-folders.sh';

    public function test_the_preview_lists_what_each_side_changed_since_the_commit_both_started_from(): void
    {
        $root = sys_get_temp_dir().'/transfer-'.Str::random(8);

        Process::run(['sh', base_path(self::FOLDERS_SCRIPT), $root])->throw();

        $machineList = $this->listOf("{$root}/machine", '');
        $head = Process::path("{$root}/machine")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();
        $serverList = $this->listOf("{$root}/server", trim($head));

        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, $machineList);
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $docker->output = $serverList;

        $this->app->call([new PreviewProjectTransfer($project->id, $transfer->id), 'handle']);

        File::deleteDirectory($root);

        $stored = $project->fresh()->getTransfer($transfer->id);
        $preview = $stored->preview->get();
        $sending = array_map(self::describe(...), $preview->sending);
        $getting = array_map(self::describe(...), $preview->getting);

        $this->assertSame(ProjectTransferStatus::Previewed, $stored->status);
        $this->assertSame(trim($head), $stored->base->get());

        $this->assertSame([
            ['README', 'changed', 'contents'],
            ['run.sh', 'changed', 'mode'],
            ['shared.txt', 'changed_on_both_sides', 'contents'],
        ], $sending);

        $this->assertSame([['shared.txt', 'changed_on_both_sides', 'contents']], $getting);

        $this->assertSame(['pipe'], $preview->unsupported);
    }

    public function test_a_project_without_files_on_the_journal_previews_every_file_of_the_machine_as_new(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');
        $transfer = $this->transferOf($project, "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME");

        $this->app->call([new PreviewProjectTransfer($project->id, $transfer->id), 'handle']);

        $preview = $project->fresh()->getTransfer($transfer->id)->preview->get();

        $this->assertSame([['README', 'added', 'contents']], array_map(self::describe(...), $preview->sending));
    }

    public function test_the_private_files_a_driver_names_stay_out_of_the_list_in_any_folder(): void
    {
        $folder = sys_get_temp_dir().'/transfer-list-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/docs");

        File::put("{$folder}/CLAUDE.local.md", 'mine');
        File::put("{$folder}/docs/CLAUDE.local.md", 'mine');
        File::put("{$folder}/notes.md", 'n');

        $kept = $this->listOf($folder, '', 'CLAUDE.local.md');
        $unnamed = $this->listOf($folder, '', '');

        File::deleteDirectory($folder);

        $this->assertStringNotContainsString('CLAUDE.local.md', $kept);
        $this->assertStringContainsString('notes.md', $kept);
        $this->assertStringContainsString('docs/CLAUDE.local.md', $unnamed);
    }

    public function test_a_listing_that_does_not_end_fails_the_transfer(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, "head\tnone");
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $docker->exitCode = 137;

        $this->app->call([new PreviewProjectTransfer($project->id, $transfer->id), 'handle']);

        $this->assertSame(ProjectTransferStatus::Failed, $project->fresh()->getTransfer($transfer->id)->status);
    }

    public function test_a_preview_that_breaks_off_fails_the_transfer(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, "head\tnone");
        $job = new PreviewProjectTransfer($project->id, $transfer->id);

        $job->failed();

        $this->assertSame('long', $job->connection);
        $this->assertSame(ProjectTransferStatus::Failed, $project->fresh()->getTransfer($transfer->id)->status);
    }

    /**
     * What the list script prints for the folder, with the files of the base commit when one is given.
     */
    private function listOf(string $folder, string $base, string $privateFiles = ''): string
    {
        $environment = [
            'FOLDER' => $folder,
            'BASE' => $base,
            'PRIVATE_FILES' => $privateFiles,
        ];

        return Process::env($environment)->run(['sh', base_path(self::LIST_SCRIPT)])->throw()->output();
    }

    /**
     * A change as its path, type and whether only its mode differs.
     *
     * @param  TransferChangeData  $change
     * @return list<string>
     */
    private static function describe(TransferChangeData $change): array
    {
        $mode = $change->isModeOnly ? 'mode' : 'contents';

        return [$change->path, $change->type->value, $mode];
    }
}
