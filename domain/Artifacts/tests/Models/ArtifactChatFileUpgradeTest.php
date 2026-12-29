<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_02_22_100000_add_chat_file_to_artifacts_table.php')]
final class ArtifactChatFileUpgradeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_an_upgrade_adds_the_note_to_the_artifacts_there_are(): void
    {
        $this->actor();

        $id = $this->artifactOf($this->agentActor())->id;

        Schema::table('artifacts', static fn (Blueprint $table) => $table->dropColumn('holds_chat_file'));

        (require base_path('domain/Artifacts/database/migrations/2027_02_22_100000_add_chat_file_to_artifacts_table.php'))
            ->up();

        $this->assertFalse(Artifact::query()->findOrFail($id)->holds_chat_file);
    }
}
