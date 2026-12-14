<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\Controllers\CompleteProjectTransferController;
use Domain\Projects\Tests\Support\SeedsTransfers;

#[Tests(CompleteProjectTransferController::class)]
final class CompleteProjectTransferControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_machine_says_the_files_it_got_arrived(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, "head\tnone", TransferDirection::Get);

        $this->withToken($key)->post(route('projects.transfers.done', $transfer->id))->assertOk()->assertSeeText('status=completed');

        $this->assertSame(ProjectTransferStatus::Completed, $project->fresh()->getTransfer($transfer->id)->status);
    }
}
