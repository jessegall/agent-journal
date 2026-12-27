<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\Controllers\ShowProjectTransferFilesController;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowProjectTransferFilesController::class)]
final class ShowProjectTransferFilesControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_the_packed_files_are_downloaded_once_they_are_ready(): void
    {
        $uploads = sys_get_temp_dir().'/uploads-'.Str::random(8);

        config(['projects.transfers_folder' => "{$uploads}/transfers"]);

        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, "head\tnone", TransferDirection::Get);

        $this->withExceptionHandling();
        $this->withToken($key)->get(route('projects.transfers.download', $transfer->id))->assertNotFound();

        File::ensureDirectoryExists("{$uploads}/transfers/{$transfer->id}");

        File::put("{$uploads}/transfers/{$transfer->id}/files.tar", 'archive');

        $this->dispatch(
            new UpdateProjectTransferCommand($project->id, $transfer->id, UpdateProjectTransferData::ready()),
        );

        $other = $this->readyProject('/projects/other');
        $otherKey = $this->linkProject($other);
        $address = route('projects.transfers.download', $transfer->id);

        $this->withToken($otherKey)->get($address)->assertNotFound();

        $response = $this->withToken($key)->get(route('projects.transfers.download', $transfer->id))->assertOk();
        $body = $response->streamedContent();

        File::deleteDirectory($uploads);

        $this->assertSame('archive', $body);
    }
}
