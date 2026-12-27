<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Closure;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Jobs\EndedTransferCleanup;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\TransferFiles;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndedTransferCleanup::class)]
final class EndedTransferCleanupTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    private string $transfersFolder;

    private Project $project;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->transfersFolder = sys_get_temp_dir().'/transfers-'.Str::random(8);

        config(['projects.transfers_folder' => $this->transfersFolder]);

        $this->actor();

        $this->project = $this->readyProject();
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->transfersFolder);

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{Closure(): UpdateProjectTransferData}>
     */
    public static function ends(): iterable
    {
        yield 'arrived' => [static fn (): UpdateProjectTransferData => UpdateProjectTransferData::placed([])];

        yield 'arrived without a file the machine kept' => [
            static fn (): UpdateProjectTransferData => UpdateProjectTransferData::placed(['README']),
        ];

        yield 'failed' => [UpdateProjectTransferData::failed(...)];
    }

    /**
     * @param  Closure(): UpdateProjectTransferData  $end
     */
    #[DataProvider('ends')]
    public function test_the_files_of_a_transfer_that_ended_are_deleted(Closure $end): void
    {
        $transfer = $this->movingTransfer();

        $this->dispatch(new UpdateProjectTransferCommand($this->project->id, $transfer->id, $end()));

        $this->assertFalse($this->areFilesKeptOf($transfer));
    }

    public function test_the_files_of_a_transfer_stay_until_it_ends(): void
    {
        $transfer = $this->movingTransfer();

        $this->assertTrue($this->areFilesKeptOf($transfer));

        $ready = UpdateProjectTransferData::ready();

        $this->dispatch(new UpdateProjectTransferCommand($this->project->id, $transfer->id, $ready));

        $this->assertTrue($this->areFilesKeptOf($transfer));
    }

    public function test_the_files_of_a_transfer_go_with_its_project(): void
    {
        $transfer = $this->movingTransfer();

        $this->dispatch(new DeleteProjectCommand($this->project->id, DeleteProjectData::new()));

        $this->assertFalse($this->areFilesKeptOf($transfer));
    }

    public function test_a_fetch_keeps_its_folder_while_it_can_still_run(): void
    {
        $folder = "{$this->transfersFolder}/".CheckoutGitRunner::FETCH_PREFIX.Str::ulid();

        File::ensureDirectoryExists($folder);

        $this->app->call(new EndedTransferCleanup()->handle(...));

        $this->assertDirectoryExists($folder);

        $this->travel(2)->hours();
        $this->app->call(new EndedTransferCleanup()->handle(...));

        $this->assertDirectoryDoesNotExist($folder);
    }

    /**
     * A transfer that moves its files, with what is kept for it.
     */
    private function movingTransfer(): ProjectTransfer
    {
        $transfer = $this->previewedTransferOf(
            $this->project,
            self::MACHINE_LIST,
            self::MACHINE_LIST,
            TransferDirection::Get,
        );

        $data = ApplyProjectTransferData::new(ListedFolder::fromPrinted(self::MACHINE_LIST)->digest, ['README']);

        Bus::fake([PackProjectTransfer::class]);

        $this->dispatch(new ApplyProjectTransferCommand($this->project->id, $transfer->id, $data));

        $this->app->make(TransferFiles::class)->stage($transfer->id, ['README']);

        return $transfer;
    }

    /**
     * Whether something is still kept for the transfer after a clean-up.
     */
    private function areFilesKeptOf(ProjectTransfer $transfer): bool
    {
        $this->app->call(new EndedTransferCleanup()->handle(...));

        return File::isDirectory("{$this->transfersFolder}/{$transfer->id}");
    }
}
