<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Models\User;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Data\ArtifactLinkEndData;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Events\ArtifactReviewChanged;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(EndArtifactLinkCommand::class)]
final class EndArtifactLinkTest extends EngineTestCase
{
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

    public function test_it_ends_the_link_without_an_address_or_a_lease_and_succeeds_again(): void
    {
        $this->sharedLink($this->artifactId);

        ArtifactLinkLease::pause();
        Queue::fake();

        $ended = $this->end(1);
        $again = $this->end(1);
        $link = $this->linkOf($this->artifactId);

        $this->assertTrue($ended->isEnded && $again->isEnded);
        $this->assertSame(
            [2, true, true, LinkEndReason::Ended],
            [$link->generation, $link->secret_digest->isEmpty(), $link->release_id->isEmpty(), $link->end_reason->get()],
        );
        $this->assertDatabaseCount('artifact_releases', 0);

        Queue::assertPushedTimes(RemoveReleaseFolder::class, 1);
    }

    public function test_the_page_of_the_artifact_hears_of_the_end_once(): void
    {
        $this->sharedLink($this->artifactId);

        $this->journal
            ->dispatched([
                new EndArtifactLinkCommand($this->artifactId, 1),
                new EndArtifactLinkCommand($this->artifactId, 1),
            ], function (AssertableJournal $journal): void {
                $journal->assertRaised(ArtifactReviewChanged::class, times: 1);
            });
    }

    public function test_it_leaves_a_newer_link_alone(): void
    {
        $this->sharedLink($this->artifactId);
        $this->sharedLink($this->artifactId, 'second secret');

        $ended = $this->end(1);

        $this->assertFalse($ended->isEnded);
        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
    }

    public function test_an_agent_never_ends_one(): void
    {
        $this->sharedLink($this->artifactId);

        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->end(1), LinkRefused::class));
        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
    }

    /**
     * Ends the link of the generation.
     */
    private function end(int $generation): ArtifactLinkEndData
    {
        return $this->dispatch(new EndArtifactLinkCommand($this->artifactId, $generation));
    }
}
