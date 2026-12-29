<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use App\Models\User;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(EndArtifactLinksCommand::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class EndArtifactLinksTest extends EngineTestCase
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

    public function test_it_ends_the_links_of_the_door_and_leaves_the_others(): void
    {
        $this->sharedLink($this->artifactId);
        $this->dispatch(new EndArtifactLinksCommand(LinkEndReason::AddressLeft, new Some(LinkDoor::Tunnel)));

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());

        $this->dispatch(new EndArtifactLinksCommand(LinkEndReason::AddressLeft, new Some(LinkDoor::Direct)));

        $this->assertSame(LinkEndReason::AddressLeft, $this->linkOf($this->artifactId)->end_reason->get());
    }

    public function test_it_ends_those_a_person_issued_and_their_open_reviews(): void
    {
        $this->sharedLink($this->artifactId);
        $this->readyRelease($this->artifactId);

        $this->dispatch(new EndArtifactLinksCommand(
            LinkEndReason::AccountGone,
            issuerActorId: new Some($this->person->actorId()),
        ));

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isEmpty());
        $this->assertDatabaseCount('artifact_releases', 0);
    }
}
