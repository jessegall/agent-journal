<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Testing\Attributes\WritesRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds profile selections, their choices and builds straight into the tables, until the commands that save a choice
 * and build it exist.
 */
trait SeedsToolkitBuilds
{
    /**
     * The target a seeded build is made for unless a test names another.
     */
    private const string SEEDED_TARGET_DIGEST = 'dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd';

    private const string SEEDED_SELECTION_DIGEST = 'cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc';

    /**
     * Writes a selection of the profile that applied a choice reaching the keys, and gives the selection's id.
     *
     * @param  string  $profileId
     * @param  list<string>  $keys
     * @param  string  $digest
     * @return string
     */
    #[WritesRecords('a choice in a given state, which only a run of the image worker reaches')]
    protected function seedSelection(string $profileId, array $keys, string $digest = self::SEEDED_SELECTION_DIGEST): string
    {
        $selectionId = (string) Str::ulid();
        $keysJson = json_encode($keys, JSON_THROW_ON_ERROR);

        $manifest = json_encode([
            'chosen' => [],
            'entries' => [],
            'stepKeys' => [],
            'digest' => $digest,
        ], JSON_THROW_ON_ERROR);

        DB::table('toolkit_selections')->insert([
            'id' => $selectionId,
            'profile_id' => $profileId,
            'version' => 1,
            'applied_version' => 1,
            'applied_keys' => $keysJson,
            'applied_digest' => $digest,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('toolkit_choices')->insert([
            'id' => (string) Str::ulid(),
            'toolkit_selection_id' => $selectionId,
            'number' => 1,
            'profile_name' => "Profile {$profileId}",
            'manifest' => $manifest,
            'digest' => $digest,
            'actor_id' => 'actor-1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $selectionId;
    }

    /**
     * Writes a ready build of the toolkits with the digest, with one attempt of the proof, and gives the build's id.
     */
    #[WritesRecords('a build in a given state of its life, which only the image worker reaches')]
    protected function seedBuild(
        string $proofDigest,
        string $selectionDigest = self::SEEDED_SELECTION_DIGEST,
        string $targetDigest = self::SEEDED_TARGET_DIGEST,
    ): string {
        $buildId = (string) Str::ulid();

        $manifest = json_encode([
            'chosen' => [],
            'entries' => [],
            'stepKeys' => [],
            'digest' => $selectionDigest,
        ], JSON_THROW_ON_ERROR);

        DB::table('toolkit_builds')->insert([
            'id' => $buildId,
            'target_digest' => $targetDigest,
            'selection_digest' => $selectionDigest,
            'manifest' => $manifest,
            'target' => '{}',
            'status' => 'ready',
            'published_attempt' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('toolkit_attempts')->insert([
            'id' => (string) Str::ulid(),
            'toolkit_build_id' => $buildId,
            'number' => 1,
            'release' => 'release-1',
            'proof_digest' => $proofDigest,
            'status' => 'ready',
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $buildId;
    }
}
