<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Models\User;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\DB;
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

        $this->dispatch(new RenewArtifactLinkLeaseCommand($address, $rules, 60, $revision, 'fixture', 1));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }

    public function test_a_renewal_names_the_viewer_that_may_read(): void
    {
        $this->lease();

        $this->assertSame('fixture', ArtifactLinkLease::query()->whereKey('journal')->value('viewer_build'));
    }

    public function test_another_writer_leaves_the_link_open_and_lets_go_of_the_review(): void
    {
        $this->sharedLink($this->artifactId);

        $link = $this->linkOf($this->artifactId);

        $this->leaseWith('another-writer');

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
        $this->assertSame(1, ArtifactRelease::query()->forArtifact($this->artifactId)->count());
        $this->assertCount(1, $this->shownBy($link->secret_digest->get()));
    }

    public function test_the_viewer_still_shows_the_version_after_another_writer(): void
    {
        $this->sharedLink($this->artifactId);

        $this->leaseWith('another-writer');

        [$shown] = DB::select(
            'SELECT * FROM artifact_viewer.read_screen(?, ?, ?, 1, null, null, ?, null)',
            [$this->digestOfLink(), self::ORIGIN, LinkDoor::Direct->value, 'fixture'],
        );

        $this->assertSame(1, json_decode($shown->display, true, flags: JSON_THROW_ON_ERROR)['version']);
    }

    public function test_a_link_with_a_password_still_asks_for_it_after_another_writer(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $password = new Some(hash('sha256', 'what the password gives'));

        $this->dispatch(new IssueArtifactLinkCommand(
            $this->artifactId,
            $this->approval($release, passwordDigest: $password),
        ));

        $this->leaseWith('another-writer');

        [$answer] = DB::select(
            'SELECT artifact_viewer.asks_password(?, ?, ?, ?) AS asks',
            [$this->digestOfLink(), self::ORIGIN, LinkDoor::Direct->value, 'fixture'],
        );

        $this->assertTrue($answer->asks);
    }

    public function test_a_raised_number_ends_the_links_to_older_copies_and_says_why(): void
    {
        $this->sharedLink($this->artifactId);

        $digest = $this->linkOf($this->artifactId)->secret_digest->get();

        $this->leaseWith('another-writer', ReleaseRules::OLDEST_SAFE_COPY + 1);

        $this->assertSame(LinkEndReason::Updated, $this->linkOf($this->artifactId)->end_reason->get());
        $this->assertSame(0, ArtifactRelease::query()->forArtifact($this->artifactId)->count());
        $this->assertCount(0, $this->shownBy($digest));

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
    private function leaseWith(string $rules, int $oldestSafe = ReleaseRules::OLDEST_SAFE_COPY): void
    {
        $this->dispatch(new RenewArtifactLinkLeaseCommand(
            new LinkAddress(self::ORIGIN, LinkDoor::Direct),
            $rules,
            60,
            ArtifactLinkLease::currentRevision(),
            'fixture',
            $oldestSafe,
        ));
    }

    /**
     * The digest of the secret of the artifact's link.
     */
    private function digestOfLink(): string
    {
        return $this->linkOf($this->artifactId)->secret_digest->get();
    }

    /**
     * What the viewer of public links reads of the first screen behind the link.
     *
     * @param  string  $secretDigest
     * @return list<object>
     */
    private function shownBy(string $secretDigest): array
    {
        return DB::select(
            'SELECT * FROM artifact_viewer.read_screen(?, ?, ?, 1, null, null, ?)',
            [$secretDigest, self::ORIGIN, LinkDoor::Direct->value, 'fixture'],
        );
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
