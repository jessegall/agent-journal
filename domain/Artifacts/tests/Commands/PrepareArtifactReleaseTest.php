<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Models\User;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Data\KeptVersionsData;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareArtifactReleaseCommand::class)]
final class PrepareArtifactReleaseTest extends EngineTestCase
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

    public function test_it_starts_a_copy_for_the_address_links_open_at_and_refuses_without_one(): void
    {
        $this->assertThrows(fn () => $this->preparedRelease($this->artifactId), LinkRefused::class);

        $this->lease();

        Queue::fake([MakeArtifactRelease::class]);

        $release = $this->preparedRelease($this->artifactId);

        $this->assertSame(
            [self::ORIGIN, LinkDoor::Direct, ReleaseState::Preparing, 1, $this->person->actorId()],
            [$release->origin, $release->door, $release->state, $release->version, $release->reviewer_actor_id],
        );

        $this->assertThrows(
            fn () => $this->dispatch(new PrepareArtifactReleaseCommand($this->artifactId, 9)),
            ArtifactRefused::class,
        );
    }

    public function test_a_version_under_review_is_kept_past_the_limit_until_the_review_is_gone(): void
    {
        $this->lease();

        $release = $this->preparedRelease($this->artifactId);
        $artifact = Artifact::query()->findOrFail($this->artifactId);

        $this->publish($this->agentOf($artifact), $this->artifactId, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders again</h1>',
            ],
        ]);

        $artifact->refresh()->keepNewestVersions(KeptVersionsData::from(['count' => 1]));

        $this->assertTrue($artifact->versionNumbered(1)->isDefined());

        $this->dispatch(new EndArtifactLinksCommand(
            LinkEndReason::Ended,
            issuerActorId: new Some($this->person->actorId()),
        ));

        $this->assertDatabaseMissing('artifact_releases', ['id' => $release->id]);

        $artifact->keepNewestVersions(KeptVersionsData::from(['count' => 1]));

        $this->assertTrue($artifact->versionNumbered(1)->isEmpty());
    }

    public function test_an_artifact_has_one_review_open_until_the_person_gives_it_up(): void
    {
        $this->lease();

        $first = $this->preparedRelease($this->artifactId);

        $this->assertThrows(
            fn () => $this->dispatch(new PrepareArtifactReleaseCommand($this->artifactId, 1)),
            LinkRefused::class,
        );

        $this->dispatch(new PrepareArtifactReleaseCommand($this->artifactId, 1, new Some($first->id)));

        $this->assertDatabaseMissing('artifact_releases', ['id' => $first->id]);
        $this->assertDatabaseCount('artifact_releases', 1);
    }

    #[WritesRecords('a journal full of copies, which takes more screens than a test can make')]
    public function test_it_reserves_room_and_refuses_without_it(): void
    {
        $this->lease();

        $release = $this->preparedRelease($this->artifactId);

        $release->bytes = ArtifactRelease::ROOM_LIMIT - ArtifactRelease::BYTE_LIMIT + 1;

        $release->save();

        [, $other] = $this->publishedScreen();

        $this->assertThrows(
            fn () => $this->dispatch(new PrepareArtifactReleaseCommand($other, 1)),
            LinkRefused::class,
        );
    }

    public function test_only_the_signed_in_person_themselves_starts_one(): void
    {
        $this->lease();

        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->assertThrows(
            fn () => $this->preparedRelease($this->artifactId),
            LinkRefused::class,
        ));

        $this->assertDatabaseCount('artifact_releases', 0);
    }

    /**
     * The agent the artifact belongs to.
     */
    private function agentOf(Artifact $artifact): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($artifact->actor_id);
    }
}
