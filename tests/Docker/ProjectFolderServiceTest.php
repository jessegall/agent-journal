<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\ProjectFolderService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The project manager in the agent daemon prepares an exported folder once, writing its marker without replacing a
 * marker of another folder, echoes the operation and the folder's identity, proves direct reading, and answers the same
 * when the folder is read back after a lost answer.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the project manager image; later runs reuse its cache.')]
final class ProjectFolderServiceTest extends DockerTestCase
{
    private string $volume;

    protected function setUp(): void
    {
        parent::setUp();

        $this->volume = 'journal-test-export-'.Str::lower(Str::random(8));
        $this->engine()->post('/volumes/create', ['Name' => $this->volume])->throw();
    }

    protected function tearDown(): void
    {
        $this->engine()->delete("/volumes/{$this->volume}?force=true");

        parent::tearDown();
    }

    #[Test]
    public function a_prepared_folder_is_read_back_with_the_same_receipt(): void
    {
        $manager = $this->app->make(ProjectFolderService::class);

        $prepared = $manager->run(ProjectFolderOperationType::Prepare, $this->volume, 'folder-1', 'operation-1', 1);
        $readBack = $manager->run(ProjectFolderOperationType::Inspect, $this->volume, 'folder-1', 'operation-1', 1);

        $this->assertTrue($prepared->answers('folder-1', 'operation-1', 1));
        $this->assertNull($prepared->diagnostic);
        $this->assertTrue($prepared->capabilities->allowsDirectRead);
        $this->assertTrue($prepared->capabilities->allowsDirectWrite);
        $this->assertNull($prepared->writeDiagnostic);
        $this->assertNotNull($prepared->identity);
        $this->assertSame([$prepared->identity, null], [$readBack->identity, $readBack->diagnostic]);
    }

    #[Test]
    public function a_folder_marked_for_another_folder_is_refused(): void
    {
        $manager = $this->app->make(ProjectFolderService::class);
        $manager->run(ProjectFolderOperationType::Prepare, $this->volume, 'folder-1', 'operation-1', 1);

        $other = $manager->run(ProjectFolderOperationType::Prepare, $this->volume, 'folder-2', 'operation-2', 1);

        $this->assertSame('marker_of_another_folder', $other->diagnostic);
    }

    #[Test]
    public function a_folder_never_prepared_reads_back_as_unmarked(): void
    {
        $readBack = $this->app->make(ProjectFolderService::class)
            ->run(ProjectFolderOperationType::Inspect, $this->volume, 'folder-1', 'operation-1', 1);

        $this->assertSame('marker_missing', $readBack->diagnostic);
    }
}
