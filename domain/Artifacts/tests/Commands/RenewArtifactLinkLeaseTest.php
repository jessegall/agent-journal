<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Models\User;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewArtifactLinkLeaseCommand::class)]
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
        $rules = $this->app->make(ReleaseRules::class)->number();

        $this->dispatch(new RenewArtifactLinkLeaseCommand($address, $rules, 60, $revision, 'fixture'));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }

    public function test_a_renewal_names_the_viewer_that_may_read(): void
    {
        $this->lease();

        $this->assertSame('fixture', ArtifactLinkLease::query()->whereKey('journal')->value('viewer_build'));
    }

    public function test_another_writer_ends_the_links_and_reviews_and_going_back_brings_none_back(): void
    {
        $this->sharedLink($this->artifactId);
        $this->preparedRelease($this->artifactId);

        $this->leaseWith('another-writer');

        $this->assertSame(LinkEndReason::Updated, $this->linkOf($this->artifactId)->end_reason->get());
        $this->assertSame(0, ArtifactRelease::query()->forArtifact($this->artifactId)->count());

        $this->lease();

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isEmpty());
    }

    public function test_the_same_writer_keeps_the_link_and_its_expiry(): void
    {
        $this->sharedLink($this->artifactId);

        $expiresAt = $this->linkOf($this->artifactId)->expires_at;

        ArtifactLinkLease::pause();

        $this->lease();

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
        $this->assertTrue($expiresAt->equalTo($this->linkOf($this->artifactId)->expires_at));
    }

    /**
     * Leases the address for a writer of the given number.
     */
    private function leaseWith(string $rules): void
    {
        $this->dispatch(new RenewArtifactLinkLeaseCommand(
            new LinkAddress(self::ORIGIN, LinkDoor::Direct),
            $rules,
            60,
            ArtifactLinkLease::currentRevision(),
            'fixture',
        ));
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
