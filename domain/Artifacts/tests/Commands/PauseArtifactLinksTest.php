<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use App\Models\User;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PauseArtifactLinksCommand::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class PauseArtifactLinksTest extends EngineTestCase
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

    public function test_a_pause_of_a_door_leaves_the_other_and_keeps_the_link(): void
    {
        $this->sharedLink($this->artifactId);

        $this->dispatch(new PauseArtifactLinksCommand(new Some(LinkDoor::Tunnel)));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isDefined());

        $this->dispatch(new PauseArtifactLinksCommand());

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());

        $this->lease();

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
    }
}
