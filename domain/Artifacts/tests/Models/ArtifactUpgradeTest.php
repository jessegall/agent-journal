<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_02_16_240700_create_artifacts_table.php')]
final class ArtifactUpgradeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_an_upgrade_adds_the_tables_and_numbers_the_first_artifact_one(): void
    {
        Schema::drop('artifact_screens');
        Schema::drop('artifact_files');
        Schema::drop('artifact_versions');
        Schema::drop('artifacts');

        DB::statement('DROP SEQUENCE IF EXISTS artifacts_number_seq');

        $this->actor();

        $agent = $this->agentActor();

        (require base_path('domain/Artifacts/database/migrations/2027_02_16_240700_create_artifacts_table.php'))->up();
        (require base_path('domain/Artifacts/database/migrations/2027_02_22_100000_add_chat_file_to_artifacts_table.php'))
            ->up();

        $this->assertTrue(Schema::hasTable('artifact_files'));
        $this->assertSame(1, $this->artifactOf($agent)->number);
    }
}
