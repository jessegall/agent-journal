<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Models\User;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\SeedsSharedLinks;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IssueArtifactLinkCommand::class)]
final class IssueArtifactLinkTest extends EngineTestCase
{
    use SeedsSharedLinks;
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

    public function test_the_same_person_asking_the_same_again_gets_the_same_receipt_and_nothing_longer(): void
    {
        $this->lease();

        $issue = $this->approval($this->readyRelease($this->artifactId));
        $first = $this->issue($issue);
        $again = $this->issue($issue);

        $this->assertEquals($first, $again);
        $this->assertSame([1, self::ORIGIN], [$first->generation, $first->origin]);
        $this->assertSame(7.0, $this->linkOf($this->artifactId)->issued_at->diffInDays($this->linkOf($this->artifactId)->expires_at));

        $release = ArtifactRelease::query()->findOrFail($issue->releaseId);
        $otherDigest = $this->approval($release, 'another secret', operationId: $issue->operationId);
        $longer = $this->approval($release, lifetime: LinkLifetime::Month, operationId: $issue->operationId);

        $this->assertThrows(fn () => $this->issue($otherDigest), LinkRefused::class);
        $this->assertThrows(fn () => $this->issue($longer), LinkRefused::class);
    }

    public function test_of_two_people_who_replace_it_only_one_does_and_a_refusal_leaves_the_link_working(): void
    {
        $this->sharedLink($this->artifactId);

        $second = $this->newActor();

        $this->signIn($second);

        $theirs = $this->readyRelease($this->artifactId);

        $this->issue($this->approval($theirs, 'their secret', 1));

        $this->signIn($this->person);

        $mine = $this->readyRelease($this->artifactId);

        $this->assertThrows(fn () => $this->issue($this->approval($mine, 'my secret', 1)), LinkRefused::class);

        $link = $this->linkOf($this->artifactId);

        $this->assertSame([2, $theirs->id], [$link->generation, $link->release_id->get()]);
        $this->assertSame($second->actorId(), $link->issuer_actor_id);
    }

    public function test_a_secret_a_shared_record_opens_with_is_refused(): void
    {
        $this->lease();
        $this->seededLink((string) Str::ulid(), ['key_digest' => hash('sha256', 'first secret')]);
        $release = $this->readyRelease($this->artifactId);

        $this->assertThrows(fn () => $this->issue($this->approval($release)), LinkRefused::class);
    }

    public function test_a_replacement_needs_another_secret_and_removes_the_copy_it_replaces(): void
    {
        $this->sharedLink($this->artifactId);

        $first = $this->linkOf($this->artifactId)->release_id->get();
        $next = $this->readyRelease($this->artifactId);

        $this->assertThrows(fn () => $this->issue($this->approval($next, generation: 1)), LinkRefused::class);

        Queue::fake();

        $this->issue($this->approval($next, 'second secret', 1));

        $this->assertDatabaseMissing('artifact_releases', ['id' => $first]);

        Queue::assertPushed(RemoveReleaseFolder::class, static fn (RemoveReleaseFolder $job): bool => $job->releaseId === $first);
    }

    public function test_only_a_ready_copy_of_the_same_person_at_the_leased_address_is_shared(): void
    {
        $this->lease();

        $ready = $this->readyRelease($this->artifactId);
        $second = $this->newActor();

        $this->signIn($second);
        $this->assertThrows(fn () => $this->issue($this->approval($ready)), LinkRefused::class);

        $this->signIn($this->person);

        ArtifactLinkLease::pause();

        $this->assertThrows(fn () => $this->issue($this->approval($ready)), LinkRefused::class);

        $this->lease('https://other.example', LinkDoor::Direct);
        $this->assertThrows(fn () => $this->issue($this->approval($ready)), LinkRefused::class);

        $this->lease();

        Queue::fake([MakeArtifactRelease::class]);

        $prepared = $this->preparedRelease($this->artifactId);

        $this->assertThrows(fn () => $this->issue($this->approval($prepared)), LinkRefused::class);
        $this->assertDatabaseCount('artifact_links', 0);
    }

    public function test_a_changed_file_blocks_the_approval_and_a_later_publish_does_not(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $seen = $this->approval($release);
        $file = "{$release->id}/1";
        $kept = Storage::disk('artifact-releases')->get($file);

        Storage::disk('artifact-releases')->put($file, "{$kept} ");

        $this->assertThrows(fn () => $this->issue($seen), LinkRefused::class);

        Storage::disk('artifact-releases')->put($file, (string) $kept);

        $this->publish($this->agentOf($this->artifactId), $this->artifactId, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Later</h1>',
            ],
        ]);

        $this->assertSame(1, $this->issue($seen)->generation);
    }

    public function test_an_agent_never_issues_one(): void
    {
        $this->lease();

        $issue = $this->approval($this->readyRelease($this->artifactId));
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->issue($issue), LinkRefused::class));

        $this->assertDatabaseCount('artifact_links', 0);
    }

    public function test_visitors_play_only_a_copy_that_was_previewed(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->playableArtifact());
        $issue = $this->approval($release, plays: true);
        $refused = fn () => $this->dispatch(new IssueArtifactLinkCommand($release->artifact_id, $issue));

        $this->assertThrows($refused, LinkRefused::class);

        $this->previewed($release);
        $this->dispatch(new IssueArtifactLinkCommand($release->artifact_id, $issue));

        $this->assertTrue($this->linkOf($release->artifact_id)->plays);
    }

    /**
     * The agent the artifact belongs to.
     */
    private function agentOf(string $artifactId): Actor
    {
        return $this->app->make(ActorResolver::class)
            ->actorOf(Artifact::query()->findOrFail($artifactId)->actor_id);
    }

    /**
     * Issues what was approved.
     */
    private function issue(LinkIssue $issue): ArtifactLinkReceiptData
    {
        return $this->dispatch(new IssueArtifactLinkCommand($this->artifactId, $issue));
    }
}
