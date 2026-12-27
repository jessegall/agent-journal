<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\Controllers\CreateProjectTransferController;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProjectTransferController::class)]
final class CreateProjectTransferControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_machines_list_starts_a_transfer_and_the_script_gets_its_id(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);

        Bus::fake([PreviewProjectTransfer::class]);

        $body = [
            'direction' => 'send',
            'list' => "head\tnone",
        ];

        $response = $this->withToken($key)->post(route('projects.transfers.store'), $body)->assertStatus(202);
        $transfer = $project->fresh()->firstTransfer()->get();

        $response->assertSeeText("transfer={$transfer->id}");

        $this->assertSame(TransferDirection::Send, $transfer->direction);

        Bus::assertDispatched(PreviewProjectTransfer::class);
    }

    public function test_a_key_no_linked_folder_holds_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->linkProject($project);

        $this->withExceptionHandling();

        $body = [
            'direction' => 'send',
            'list' => "head\tnone",
        ];

        $this->withToken(str_repeat('0', 64))->post(route('projects.transfers.store'), $body)->assertUnauthorized();

        $this->assertFalse($project->fresh()->hasTransfers());
    }
}
