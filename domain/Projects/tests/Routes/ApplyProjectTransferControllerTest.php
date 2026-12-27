<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Http\Controllers\ApplyProjectTransferController;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApplyProjectTransferController::class)]
final class ApplyProjectTransferControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    public function test_the_chosen_files_are_kept_for_the_agents_docker_and_their_send_starts(): void
    {
        $uploads = sys_get_temp_dir().'/uploads-'.uniqid();

        config(['projects.transfers_folder' => "{$uploads}/transfers"]);

        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::MACHINE_LIST);

        Bus::fake([SendProjectTransfer::class]);

        $body = [
            'digest' => ListedFolder::fromPrinted(self::MACHINE_LIST)->digest,
            'paths' => "README\n",
            'files' => UploadedFile::fake()->create('files.tar', 1),
        ];

        $response = $this->withToken($key)
            ->post(route('projects.transfers.files', $transfer->id), $body)
            ->assertStatus(202);

        $stagedPaths = File::get("{$uploads}/transfers/{$transfer->id}/paths");
        $isArchiveStaged = File::exists("{$uploads}/transfers/{$transfer->id}/files.tar");

        File::deleteDirectory($uploads);

        $response->assertSeeText('status=sending');

        $this->assertSame("README\n", $stagedPaths);
        $this->assertTrue($isArchiveStaged);
        $this->assertSame(ProjectTransferStatus::Sending, $project->fresh()->getTransfer($transfer->id)->status);

        Bus::assertDispatched(SendProjectTransfer::class);
    }

    public function test_the_questions_after_a_preview_leave_the_limit_of_the_send_alone(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::MACHINE_LIST);

        for ($question = 0; $question < 21; $question++) {
            $this->withToken($key)->get(route('projects.transfers.show', $transfer->id))->assertOk();
        }

        $body = [
            'digest' => str_repeat('a', 64),
            'paths' => "README\n",
        ];

        $status = $this->withExceptionHandling()
            ->withToken($key)
            ->post(route('projects.transfers.files', $transfer->id), $body)
            ->status();

        $this->assertNotSame(429, $status);
    }

    public function test_a_transfer_of_another_project_is_not_found(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->transferOf($project, self::MACHINE_LIST);
        $key = $this->linkProject($this->readyProject('/projects/other'));

        $this->withExceptionHandling();

        $body = [
            'digest' => str_repeat('a', 64),
            'paths' => "README\n",
        ];

        $this->withToken($key)->post(route('projects.transfers.files', $transfer->id), $body)->assertNotFound();
    }
}
