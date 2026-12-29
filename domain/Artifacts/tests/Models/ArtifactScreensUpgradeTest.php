<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_02_16_240900_create_artifact_screens_table.php')]
final class ArtifactScreensUpgradeTest extends EngineTestCase
{
    public function test_an_upgrade_adds_the_table_beside_the_versions_there_are(): void
    {
        Schema::drop('artifact_screens');

        (require base_path('domain/Artifacts/database/migrations/2027_02_16_240900_create_artifact_screens_table.php'))->up();

        $this->assertTrue(Schema::hasColumns('artifact_screens', ['version_id', 'state', 'rules', 'claimed_at']));
    }
}
