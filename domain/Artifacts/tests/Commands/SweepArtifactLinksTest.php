<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Models\User;
use Domain\Artifacts\Commands\SweepArtifactLinks\SweepArtifactLinksCommand;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepArtifactLinksCommand::class)]
final class SweepArtifactLinksTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SharesByLink;

    private string $artifactId;

    private User $person;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_it_ends_expired_links_and_deletes_reviews_that_are_over_in_a_few_queries(): void
    {
        $this->sharedLink($this->artifactId);

        $left = $this->readyRelease($this->artifactId);

        $this->endTheTimeOf($left->id);

        $queries = $this->queriesOn('artifact_', fn () => $this->dispatch(new SweepArtifactLinksCommand()));

        $this->assertSame(LinkEndReason::Expired, $this->linkOf($this->artifactId)->end_reason->get());
        $this->assertDatabaseCount('artifact_releases', 0);
        $this->assertLessThanOrEqual(8, count($queries));
    }

    /**
     * Puts the end of the review and of the link in the past.
     */
    #[WritesRecords('a review and a link whose time is over by the database clock, which no command winds forward')]
    private function endTheTimeOf(string $releaseId): void
    {
        ArtifactRelease::query()->whereKey($releaseId)->update(['review_deadline' => now()->subMinute()]);
        ArtifactLink::query()->whereKey($this->artifactId)->update(['expires_at' => now()->subMinute()]);
    }
}
