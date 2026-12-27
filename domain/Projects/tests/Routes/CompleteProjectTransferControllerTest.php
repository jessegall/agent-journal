<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\Controllers\CompleteProjectTransferController;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CompleteProjectTransferController::class)]
final class CompleteProjectTransferControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_machine_says_the_files_it_got_arrived(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, "head\tnone", TransferDirection::Get);

        $this->withToken($key)
            ->post(route('projects.transfers.done', $transfer->id))
            ->assertOk()
            ->assertSeeText('status=completed');

        $this->assertSame(ProjectTransferStatus::Completed, $project->fresh()->getTransfer($transfer->id)->status);
    }

    public function test_files_the_machine_left_alone_leave_the_transfer_incomplete_and_named(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, "head\tnone", TransferDirection::Get);

        $this->withToken($key)
            ->post(route('projects.transfers.done', $transfer->id), ['left' => "README\nsrc/app.php\n"])
            ->assertOk();

        $stored = $project->fresh()->getTransfer($transfer->id);

        $this->assertSame(ProjectTransferStatus::Incomplete, $stored->status);
        $this->assertSame(['README', 'src/app.php'], $stored->left_paths);
    }

    public function test_the_machine_cannot_complete_a_transfer_of_another_project(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, "head\tnone", TransferDirection::Get);
        $other = $this->readyProject('/projects/other');
        $key = $this->linkProject($other);
        $address = route('projects.transfers.done', $transfer->id);

        $this->withExceptionHandling();
        $this->withToken($key)->post($address)->assertNotFound();

        $this->assertSame($transfer->status, $project->getTransfer($transfer->id)->status);
    }
}
