<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PackProjectTransfer::class)]
final class PackProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    private const string TRANSFER_SCRIPT = 'domain/Projects/resources/file-transfer/transfer.sh';

    public function test_the_chosen_files_are_packed_from_the_current_files_and_the_transfer_is_ready(): void
    {
        $uploads = sys_get_temp_dir().'/uploads-'.Str::random(8);

        config(['projects.transfers_folder' => "{$uploads}/transfers"]);

        $this->actor();

        $project = $this->readyProject();

        $transfer = $this->previewedTransferOf(
            $project,
            self::MACHINE_LIST,
            self::MACHINE_LIST,
            TransferDirection::Get,
        );

        $data = ApplyProjectTransferData::new(ListedFolder::fromPrinted(self::MACHINE_LIST)->digest, ['README']);

        Bus::fake([PackProjectTransfer::class]);

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, $data));

        $this->app->call([new PackProjectTransfer($project->id, $transfer->id), 'handle']);

        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $packs = array_values(array_filter($docker->startedContainers, self::isPack(...)));
        $stagedPaths = File::get("{$uploads}/transfers/{$transfer->id}/paths");
        $archiveMode = File::chmod("{$uploads}/transfers/{$transfer->id}/files.tar");

        File::deleteDirectory($uploads);

        $this->assertSame(ProjectTransferStatus::Ready, $project->fresh()->getTransfer($transfer->id)->status);
        $this->assertSame($project->checkoutSource()->location, $packs[0]->mounts[0]->source->get());
        $this->assertTrue($packs[0]->mounts[0]->isReadOnly);
        $this->assertSame("{$uploads}/transfers/{$transfer->id}", $packs[0]->mounts[1]->source->get());
        $this->assertTrue($packs[0]->isOffline);
        $this->assertSame("README\n", $stagedPaths);
        $this->assertSame('0666', $archiveMode);
    }

    public function test_the_pack_script_packs_only_the_chosen_files_the_folder_holds(): void
    {
        $root = sys_get_temp_dir().'/pack-'.Str::random(8);

        File::ensureDirectoryExists("{$root}/source");

        File::put("{$root}/source/README", "journal\n");
        File::put("{$root}/source/private.txt", "p\n");
        File::put("{$root}/paths", "README\ngone.txt\n");

        $environment = [
            'MODE' => 'pack',
            'SOURCE' => "{$root}/source",
            'ARCHIVE' => "{$root}/files.tar",
            'PATHS' => "{$root}/paths",
        ];

        Process::env($environment)->run(['sh', base_path(self::TRANSFER_SCRIPT)])->throw();

        $entries = Process::run(['tar', '-tf', "{$root}/files.tar"])->throw()->output();

        File::deleteDirectory($root);

        $this->assertSame("README\n", $entries);
    }

    public function test_a_pack_that_breaks_off_fails_the_transfer(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $transfer = $this->previewedTransferOf(
            $project,
            self::MACHINE_LIST,
            self::MACHINE_LIST,
            TransferDirection::Get,
        );

        $job = new PackProjectTransfer($project->id, $transfer->id);

        $job->failed();

        $this->assertSame('long', $job->connection);
        $this->assertSame(ProjectTransferStatus::Failed, $project->fresh()->getTransfer($transfer->id)->status);
    }

    /**
     * Whether the container packs a transfer's files.
     */
    private static function isPack(ContainerStart $start): bool
    {
        return $start->image === 'journal-file-transfer'
            && ($start->environment->valueOf('MODE')->getOrElse('')) === 'pack';
    }
}
