<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/database/migrations/2027_02_28_100000_create_artifact_link_tables.php')]
final class ArtifactLinkTablesTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    public function test_an_upgrade_keeps_the_artifacts_and_the_database_refuses_crossed_and_repeated_rows(): void
    {
        foreach (['artifact_links', 'artifact_release_screens', 'artifact_releases', 'artifact_link_lease'] as $table) {
            Schema::drop($table);
        }

        $this->actor();

        $agent = $this->agentActor();
        $first = $this->artifactOf($agent);
        $second = $this->artifactOf($agent);

        (require base_path('domain/Artifacts/database/migrations/2027_02_28_100000_create_artifact_link_tables.php'))->up();

        $this->assertDatabaseCount('artifacts', 2);

        $this->publish($agent, $first->id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);

        $releaseId = $this->releaseOf($first->id);

        $this->assertRefused(fn () => $this->releaseOf($second->id));
        $this->assertRefused(fn () => $this->linkOf($second->id, $releaseId));

        $this->screenOf($releaseId);

        $this->assertRefused(fn () => $this->screenOf($releaseId));
    }

    /**
     * The database refuses what the closure writes.
     */
    private function assertRefused(callable $write): void
    {
        $this->assertThrows(static fn () => DB::transaction($write(...)), QueryException::class);
    }

    /**
     * A link of the artifact to the copy.
     */
    #[WritesRecords('a link to the copy of another artifact, which no command makes')]
    private function linkOf(string $artifactId, string $releaseId): void
    {
        DB::table('artifact_links')->insert([
            'artifact_id' => $artifactId,
            'release_id' => $releaseId,
            'generation' => 1,
            'issuer_actor_id' => 'person',
            'operation_id' => (string) Str::uuid(),
            'issued_at' => now(),
            'expires_at' => now()->addDay(),
        ]);
    }

    /**
     * A frozen copy of version 1 of the artifact.
     */
    #[WritesRecords('a copy of a version the artifact does not have, which no command makes')]
    private function releaseOf(string $artifactId): string
    {
        $id = (string) Str::ulid();

        DB::table('artifact_releases')->insert([
            'id' => $id,
            'artifact_id' => $artifactId,
            'version' => 1,
            'reviewer_actor_id' => 'person',
            'origin' => 'https://journal.example',
            'door' => 'direct',
            'title' => 'Screens',
            'type' => 'design',
            'writer_rules' => 'rules',
            'state' => 'preparing',
            'review_deadline' => now()->addMinutes(30),
        ]);

        return $id;
    }

    /**
     * The first screen of the copy.
     */
    #[WritesRecords('the same screen twice, which no command makes')]
    private function screenOf(string $releaseId): void
    {
        DB::table('artifact_release_screens')->insert([
            'id' => (string) Str::ulid(),
            'release_id' => $releaseId,
            'position' => 1,
            'caption' => 'Screen 1',
            'width' => 390,
            'height' => 844,
            'length' => 10,
            'digest' => str_repeat('b', 64),
        ]);
    }
}
