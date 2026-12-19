<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Tests\Support\SeedsTransfers;

#[CommandTest(UpdateProjectTransferCommand::class)]
final class UpdateProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_preview_and_the_journals_digest_are_kept(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, "head\tnone");

        $preview = TransferPreviewData::from([
            'sending' => [],
            'getting' => [],
            'unsupported' => ['pipe'],
        ]);

        $data = UpdateProjectTransferData::from([
            'status' => ProjectTransferStatus::Previewed,
            'serverListDigest' => 'cd34',
            'preview' => $preview,
        ]);

        $this->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));

        $stored = $project->fresh()->getTransfer($transfer->id);

        $this->assertSame(ProjectTransferStatus::Previewed, $stored->status);
        $this->assertSame('cd34', $stored->server_list_digest->get());
        $this->assertSame(['pipe'], $stored->preview->get()->unsupported);
        $this->assertTrue($stored->base->isEmpty());
    }
}
