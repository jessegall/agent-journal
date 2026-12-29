<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Models\User;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewArtifactLinkLeaseCommand::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class RenewArtifactLinkLeaseTest extends EngineTestCase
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

    public function test_a_renewal_that_read_the_address_before_a_change_leases_nothing(): void
    {
        $this->lease();

        $revision = ArtifactLinkLease::currentRevision();

        ArtifactLinkLease::pause();

        $address = new LinkAddress(self::ORIGIN, LinkDoor::Direct);
        $rules = $this->app->make(StillRules::class)->number();

        $this->dispatch(new RenewArtifactLinkLeaseCommand($address, $rules, 60, $revision));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }

    public function test_another_address_ends_the_links_of_the_one_before_and_going_back_brings_none_back(): void
    {
        $this->sharedLink($this->artifactId);

        $this->lease('https://moved.example');

        $this->assertSame(LinkEndReason::AddressLeft, $this->linkOf($this->artifactId)->end_reason->get());

        $this->lease();

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isEmpty());
    }
}
