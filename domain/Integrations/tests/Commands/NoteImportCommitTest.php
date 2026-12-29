<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\NoteImportCommit\NoteImportCommitCommand;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteImportCommitCommand::class)]
final class NoteImportCommitTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_import_keeps_the_commit_it_clones(): void
    {
        $import = $this->failedImport();

        $this->dispatch(new NoteImportCommitCommand($import->id, self::SECOND_COMMIT));

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'commit' => self::SECOND_COMMIT,
        ]);
    }
}
