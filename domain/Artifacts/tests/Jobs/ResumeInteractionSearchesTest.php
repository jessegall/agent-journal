<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Domain\Artifacts\Jobs\ResumeInteractionSearches;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeInteractionSearches::class)]
final class ResumeInteractionSearchesTest extends EngineTestCase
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

    #[WritesRecords('Versions of before this column say nothing yet, which no command leaves behind.')]
    public function test_a_round_searches_each_version_never_searched(): void
    {
        [$user, $id] = $this->playableDesign();

        $this->publish($user, $id, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Home</h1>',
            ],
        ]);

        DB::table('artifact_versions')->update(['is_interactive' => null]);

        $this->app->call([new ResumeInteractionSearches(), 'handle']);

        $artifact = Artifact::query()->findOrFail($id);

        $this->assertTrue($artifact->versionNumbered(1)->get()->isInteractive());
        $this->assertFalse($artifact->versionNumbered(2)->get()->isInteractive());
        $this->assertSame(0, DB::table('artifact_versions')->whereNull('is_interactive')->count());
    }
}
