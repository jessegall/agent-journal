<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Migrations;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Integrations/database/migrations/2027_02_13_001660_let_an_import_have_no_commit.php')]
final class LetAnImportHaveNoCommitMigrationTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string MIGRATION = 'domain/Integrations/database/migrations/2027_02_13_001660_let_an_import_have_no_commit.php';

    public function test_an_upgrade_keeps_the_commit_of_an_import_and_lets_a_new_one_have_none(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->string('commit', 64)->nullable(false)->change();
        });

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $commit = collect(Schema::getColumns('repository_imports'))->firstWhere('name', 'commit');

        $this->assertTrue($commit['nullable']);
        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'commit' => self::READABLE_COMMIT]);
    }
}
