<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Data\KeptVersionsData;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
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
