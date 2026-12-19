<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;

#[CommandTest(ApplyProjectTransferCommand::class)]
final class ApplyProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    /**
     * The machine list.
     */
    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    /**
     * The server list.
     */
    private const string SERVER_LIST = "head\tnone\nfile\ttracked\t100644\tbbbb\t2\tREADME";

    public function test_the_chosen_files_are_sent_into_a_copy_of_the_current_files_once(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::SERVER_LIST);
        $data = self::chosen(ListedFolder::fromPrinted(self::MACHINE_LIST)->digest);

        Bus::fake([SendProjectTransfer::class]);

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, $data));
        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, $data));

        $stored = $project->fresh();
        $sent = $stored->getTransfer($transfer->id);
        $operation = $stored->getOperation($sent->operation_id->get());

        $this->assertSame(ProjectTransferStatus::Sending, $sent->status);
        $this->assertSame(['README'], $sent->chosen_paths);
        $this->assertSame(StorageOperationType::Transfer, $operation->type);
        $this->assertSame($stored->checkoutSource()->id, $operation->source_id->get());

        Bus::assertDispatchedTimes(SendProjectTransfer::class, 1);
    }

    public function test_files_to_get_are_packed_without_touching_the_journals_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::SERVER_LIST, TransferDirection::Get);
        $operations = $project->countOperations();

        Bus::fake([PackProjectTransfer::class]);

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, self::chosen(ListedFolder::fromPrinted(self::MACHINE_LIST)->digest)));

        $stored = $project->fresh();

        $this->assertSame(ProjectTransferStatus::Sending, $stored->getTransfer($transfer->id)->status);
        $this->assertSame($operations, $stored->countOperations());

        Bus::assertDispatched(PackProjectTransfer::class);
    }

    public function test_files_chosen_from_a_list_that_changed_since_the_preview_are_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::SERVER_LIST);

        $this->expectExceptionObject(ProjectRefused::transferListChanged());

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, self::chosen(str_repeat('c', 64))));
    }

    public function test_a_path_the_preview_does_not_send_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::SERVER_LIST);
        $digest = ListedFolder::fromPrinted(self::MACHINE_LIST)->digest;

        $data = ApplyProjectTransferData::from([
            'machineListDigest' => $digest,
            'paths' => ['.env'],
        ]);

        $this->expectExceptionObject(ProjectRefused::transferPathUnknown('.env'));

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, $data));
    }

    /**
     * README chosen from the list with the digest.
     */
    private static function chosen(string $digest): ApplyProjectTransferData
    {
        return ApplyProjectTransferData::from([
            'machineListDigest' => $digest,
            'paths' => ['README'],
        ]);
    }
}
