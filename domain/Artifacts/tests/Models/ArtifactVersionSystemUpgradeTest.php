<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_03_12_100000_keep_the_design_system_of_each_version.php')]
final class ArtifactVersionSystemUpgradeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_an_upgrade_gives_each_version_the_system_of_its_artifact(): void
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $systemId = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($systemId)));

        $this->asActor($agent, static fn () => JournalServer::tool(CreateArtifactTool::class, [
            'type' => 'design',
            'title' => 'Shop',
        ]));

        $design = Artifact::query()->where('type', ArtifactType::Design)->sole();

        $this->publish($agent, $design->id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'Hi',
            ],
        ]);

        Schema::table('artifact_versions', static function (Blueprint $table): void {
            $table->dropForeign(['system_artifact_id']);
            $table->dropIndex(['system_artifact_id', 'system_version']);
            $table->dropColumn(['system_artifact_id', 'system_version']);
        });

        $migration = base_path('domain/Artifacts/database/migrations/'
            .'2027_03_12_100000_keep_the_design_system_of_each_version.php');

        (require $migration)->up();

        $this->assertSame("{$systemId}@1", $design->versionNumbered(1)->get()->systemTie()->get());
    }
}
