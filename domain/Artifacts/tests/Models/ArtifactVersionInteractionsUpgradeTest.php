<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_03_29_100000_keep_whether_a_version_of_an_artifact_has_interactions.php')]
final class ArtifactVersionInteractionsUpgradeTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_an_upgrade_leaves_each_version_to_be_searched(): void
    {
        [, $id] = $this->playableDesign();
        $migration = require base_path('domain/Artifacts/database/migrations/'
            .'2027_03_29_100000_keep_whether_a_version_of_an_artifact_has_interactions.php');

        $migration->down();
        $migration->up();

        $version = Artifact::query()->findOrFail($id)->versionNumbered(1)->get();

        $this->assertFalse($version->isInteractive());
        $this->assertSame(1, DB::table('artifact_versions')->whereNull('is_interactive')->count());
    }
}
