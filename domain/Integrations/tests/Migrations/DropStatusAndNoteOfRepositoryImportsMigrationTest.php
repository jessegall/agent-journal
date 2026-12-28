<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Migrations;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Integrations/database/migrations/2027_02_12_108000_drop_status_and_note_of_repository_imports.php')]
final class DropStatusAndNoteOfRepositoryImportsMigrationTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string MIGRATION = 'domain/Integrations/database/migrations/2027_02_12_108000_drop_status_and_note_of_repository_imports.php';

    #[WritesRecords('an import with the status and the note that the release before the project kept, as it was before the upgrade')]
    public function test_an_upgrade_drops_the_status_and_the_note_and_keeps_the_imports(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $migration = require base_path(self::MIGRATION);

        $migration->down();
        DB::table('repository_imports')->where('id', $import->id)->update(['status' => 'cloned', 'note' => 'Cloned.']);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('repository_imports', 'status'));
        $this->assertFalse(Schema::hasColumn('repository_imports', 'note'));
        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'repository' => self::READABLE_REPOSITORY]);
    }
}
