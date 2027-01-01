<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Models\User;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Http\Data\ReleaseReviewData;
use Domain\Artifacts\Http\Resolvers\ReviewReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

/**
 * Where sharing of one version by link stands.
 */
#[TestSubject(ReviewReader::class)]
final class ReviewReaderTest extends EngineTestCase
{
    use SharesByLink;
    use WritesUpdaterReports;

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

        // A folder of its own, so no report that the machine holds decides whether links can be turned on.
        $this->reportFolder();

        $this->person = $this->actor();

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_any_person_sees_where_sharing_stands_and_no_digest(): void
    {
        $this->sharedLink($this->artifactId);

        $this->signIn($this->newActor());

        $review = $this->review();

        $this->assertSame(self::ORIGIN, $review['address']);
        $this->assertSame(1, $review['generation']);
        $this->assertSame(1, data_get($review, 'link.version'));
        $this->assertSame(self::ORIGIN, data_get($review, 'link.origin'));
        $this->assertFalse(data_get($review, 'link.isPaused'));
        $this->assertFalse(data_get($review, 'link.isTemporary'));
        $this->assertFalse(data_get($review, 'link.asksPassword'));
        $this->assertArrayNotHasKey('passwordDigest', data_get($review, 'link'));
        $this->assertStringNotContainsString(hash('sha256', 'first secret'), json_encode($review, JSON_THROW_ON_ERROR));
    }

    public function test_while_a_screen_is_worked_on_it_offers_the_last_finished_version(): void
    {
        $artifact = Artifact::query()->findOrFail($this->artifactId);

        $screens = fn (): array => ArtifactScreen::query()
            ->forVersion(Artifact::query()->findOrFail($this->artifactId)->versions()->orderByDesc('number')->firstOrFail()->id)
            ->get()->all();

        $this->assertTrue($this->reader()->inProgressOf($artifact, $screens())->isEmpty());

        $agent = $this->app->make(ActorResolver::class)->actorOf($artifact->actor_id);

        $this->publish($agent, $this->artifactId, 1, [], inProgress: ['home']);

        $this->signIn($this->person);

        $marked = Artifact::query()->findOrFail($this->artifactId);
        $found = $this->reader()->inProgressOf($marked, $screens())->get();

        $this->assertSame(__('artifacts.share.in_progress', ['screens' => 'Home']), $found->line);
        $this->assertSame(1, $found->finishedVersion->get());
        $this->assertStringContainsString('version=1', $found->shareFinished->get()->href->get());
    }

    public function test_it_says_whose_copy_it_is(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $copy = $this->review()['copy'];

        $this->assertSame($release->id, $copy['id']);
        $this->assertTrue($copy['isMine']);

        $this->signIn($this->newActor());

        $this->assertFalse(data_get($this->review(), 'copy.isMine'));
    }

    public function test_it_shows_the_current_links_reset_until_the_limit_expires(): void
    {
        $disk = Storage::fake('artifact-viewer');

        $this->sharedLink($this->artifactId);

        $release = $this->linkOf($this->artifactId)->release_id->get();
        $reset = now()->utc()->addMinute();

        $disk->put('summary', json_encode([$release => $reset->timestamp], JSON_THROW_ON_ERROR));

        $this->assertSame($reset->toIso8601String(), $this->review()['limitResetsAt']);

        $this->travel(2)->minutes();

        $this->assertNull($this->review()['limitResetsAt']);
    }

    public function test_it_says_that_an_update_ended_the_link(): void
    {
        $this->sharedLink($this->artifactId);

        $this->assertFalse($this->review()['isEndedByUpdate']);

        $this->dispatch(new RenewArtifactLinkLeaseCommand(
            new LinkAddress(self::ORIGIN, LinkDoor::Direct),
            'another-writer',
            60,
            ArtifactLinkLease::currentRevision(),
            'fixture',
            ReleaseRules::OLDEST_SAFE_COPY + 1,
        ));

        $this->assertTrue($this->review()['isEndedByUpdate']);
        $this->assertNull($this->review()['link']);
    }

    public function test_it_says_paused_once_the_links_address_stops_running(): void
    {
        $this->sharedLink($this->artifactId);

        $this->dispatch(new PauseArtifactLinksCommand());

        $this->assertNull($this->review()['address']);
        $this->assertTrue(data_get($this->review(), 'link.isPaused'));
    }

    public function test_while_links_are_off_it_offers_an_owner_to_turn_them_on(): void
    {
        $this->makeOwner($this->person);

        $this->assertTrue($this->review()['isOff']);
        $this->assertNull($this->review()['offReason']);
        $this->assertTrue($this->review()['canTurnOn']);

        $this->signIn($this->newActor());

        $this->assertFalse($this->review()['canTurnOn']);
        $this->assertSame(__('artifacts.link.refused.owner_only'), $this->review()['offReason']);
    }

    public function test_while_the_viewer_is_being_built_it_says_so_and_offers_nothing(): void
    {
        $this->makeOwner($this->person);
        $this->writeReport('building-artifact-viewer', now()->getTimestamp()."\n");

        $this->assertFalse($this->review()['canTurnOn']);
        $this->assertSame(__('artifacts.link.still_building'), $this->review()['offReason']);

        $this->travel(3)->hours();

        $this->assertNull($this->review()['offReason']);
        $this->assertTrue($this->review()['canTurnOn']);
    }

    public function test_a_viewer_that_runs_is_offered_whatever_an_install_said(): void
    {
        $this->makeOwner($this->person);

        $this->writeReport('building-artifact-viewer', now()->getTimestamp()."\n");
        $this->writeServices(['artifact-viewer' => ['1.00%', '10MiB']]);

        $this->assertTrue($this->review()['canTurnOn']);
    }

    /**
     * Where sharing of version 1 stands for whoever is signed in.
     *
     * @return array<string, mixed>
     */
    private function review(): array
    {
        $artifact = Artifact::findById($this->artifactId)->get();
        $reader = $this->app->make(ReviewReader::class);
        $copy = $reader->copyOf($artifact, 1)->map(static fn (ReleaseReviewData $ready): array => $ready->toArray());

        return [
            ...$reader->sharingOf($artifact)->toArray(),
            'copy' => $copy->getOrElse([]),
        ];
    }

    private function reader(): ReviewReader
    {
        return $this->app->make(ReviewReader::class);
    }
}
