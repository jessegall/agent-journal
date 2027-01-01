<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::drop('artifact_visitor_comments');
        Schema::drop('artifact_play_tickets');
        Schema::drop('artifact_playings');
        Schema::drop('artifact_link_lease');
        Schema::drop('artifact_links');
        Schema::drop('artifact_release_screens');
        Schema::drop('artifact_releases');
        Schema::drop('artifact_system_choices');
        Schema::drop('artifact_screens');
        Schema::drop('artifact_files');
        Schema::drop('artifact_versions');
        Schema::drop('artifacts');

        DB::statement('DROP SEQUENCE IF EXISTS artifacts_number_seq');

        $this->actor();

        $agent = $this->agentActor();

        $migrations = [
            '2027_02_16_240700_create_artifacts_table',
            '2027_02_22_100000_add_chat_file_to_artifacts_table',
            '2027_02_27_100000_create_artifact_system_choices_table',
            '2027_02_27_100100_add_design_system_to_artifacts_table',
            '2027_02_28_100000_create_artifact_link_tables',
        ];

        foreach ($migrations as $migration) {
            (require base_path("domain/Artifacts/database/migrations/{$migration}.php"))->up();
        }

        // Its own migration makes an index online, which the transaction of a test does not allow.
        Schema::table('artifacts', static function (Blueprint $table): void {
            $table->jsonb('in_progress_screens')->default('[]');
        });

        $this->assertTrue(Schema::hasTable('artifact_files'));
        $this->assertTrue(Schema::hasTable('artifact_links'));
        $this->assertSame(1, $this->artifactOf($agent)->number);
    }
}
