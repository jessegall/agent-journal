<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateProjectTransferCommand::class)]
final class CreateProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\tab12\t2\tREADME";

    public function test_a_transfer_keeps_the_machines_list_and_makes_its_preview_after_the_commit(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $transfer = $this->transferOf($project, self::MACHINE_LIST);

        $this->assertSame(TransferDirection::Send, $transfer->direction);
        $this->assertSame(ProjectTransferStatus::Previewing, $transfer->status);
        $this->assertSame(ListedFolder::fromPrinted(self::MACHINE_LIST)->digest, $transfer->machine_list_digest);
        $this->assertTrue($transfer->preview->isEmpty());
        $this->assertFalse($transfer->includes_history);

        Bus::assertDispatched(
            PreviewProjectTransfer::class,
            static fn (PreviewProjectTransfer $job): bool => $job->transferId === $transfer->id,
        );
    }
}
