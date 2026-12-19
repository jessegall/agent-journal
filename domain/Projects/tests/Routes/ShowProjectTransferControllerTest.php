<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferChangeType;
use Domain\Projects\Http\Controllers\ShowProjectTransferController;
use Domain\Projects\Tests\Support\SeedsTransfers;

#[Tests(ShowProjectTransferController::class)]
final class ShowProjectTransferControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_script_reads_the_status_and_each_change_of_the_preview(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, "head\tnone");

        $change = TransferChangeData::from([
            'path' => 'README',
            'type' => TransferChangeType::Changed,
            'bytes' => 4,
            'isTracked' => true,
            'isModeOnly' => false,
        ]);

        $preview = TransferPreviewData::from([
            'sending' => [$change],
            'getting' => [],
            'unsupported' => ['pipe'],
        ]);

        $data = UpdateProjectTransferData::from([
            'status' => ProjectTransferStatus::Previewed,
            'preview' => $preview,
        ]);

        $this->app->make(CommandBus::class)->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));

        $response = $this->withToken($key)->get(route('projects.transfers.show', $transfer->id))->assertOk();

        $response->assertSeeText('status=previewed');
        $response->assertSeeText($change->printedLine('send'));
        $response->assertSeeText(implode("\t", ['unsupported', 'pipe']));
    }

    public function test_a_transfer_of_another_project_is_not_found(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, "head\tnone");
        $other = $this->readyProject('/projects/other');
        $key = $this->linkProject($other);

        $this->withExceptionHandling();

        $this->withToken($key)->get(route('projects.transfers.show', $transfer->id))->assertNotFound();
    }
}
