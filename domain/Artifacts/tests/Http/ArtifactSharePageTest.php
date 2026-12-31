<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Http\Pages\ArtifactSharePage;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\ReadsListenedEvents;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ArtifactSharePage::class)]
final class ArtifactSharePageTest extends EngineTestCase
{
    use ReadsListenedEvents;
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

        $this->person = $this->actor();

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_any_person_sees_where_sharing_stands_and_no_digest(): void
    {
        $this->sharedLink($this->artifactId);

        $second = $this->newActor();

        $this->signIn($second);

        $response = $this->get(route('artifacts.share', [$this->artifactId, 1]))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->component('artifacts/Share')
                ->where('review.address', self::ORIGIN)
                ->where('review.generation', 1)
                ->where('review.link.version', 1)
                ->has('review.link.sharedBy')
                ->where('review.link.origin', self::ORIGIN)
                ->where('review.link.isPaused', false)
                ->where('review.link.isTemporary', false)
                ->has('review.link.endsAt'),
        );

        $response->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString(hash('sha256', 'first secret'), $response->getContent());
    }

    public function test_it_shows_the_reviewer_their_copy_and_reads_its_words_only_when_asked(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->get($route)->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('review.copy.id', $release->id)
                ->where('review.copy.isMine', true)
                ->where('review.copy.holdsSystem', false)
                ->where('review.copy.origin', self::ORIGIN)
                ->where('review.copy.files.0.caption', 'Home')
                ->where('review.copy.files.0.frame.address', "/artifact-screens/releases/{$release->id}/1")
                ->missing('words')
                ->reloadOnly('words', static fn (AssertableInertia $words) => $words
                    ->where('words.0.words', static fn ($found): bool => $found->contains('words', 'Orders'))),
        );

        $this->signIn($this->newActor());

        $this->get($route)->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('review.copy.isMine', false)
                ->has('review.copy.files', 0),
        );
    }

    public function test_it_finds_nothing_for_a_version_that_is_not_there(): void
    {
        $this->withExceptionHandling();

        $this->get(route('artifacts.share', [$this->artifactId, 9]))->assertNotFound();
    }

    public function test_it_shows_the_current_links_reset_until_the_limit_expires(): void
    {
        $disk = Storage::fake('artifact-viewer');

        $this->sharedLink($this->artifactId);

        $release = $this->linkOf($this->artifactId)->release_id->get();
        $reset = now()->utc()->addMinute();

        $disk->put('summary', json_encode([$release => $reset->timestamp], JSON_THROW_ON_ERROR));

        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.limitResetsAt', $reset->toIso8601String()));

        $this->travel(2)->minutes();

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.limitResetsAt', null));
    }

    public function test_it_says_how_much_a_link_is_read_through_a_tunnel_alone(): void
    {
        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->lease();

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.tunnelAllowance', null));

        $this->lease(door: LinkDoor::Tunnel);

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.tunnelAllowance', '187 MB'));
    }

    public function test_it_says_that_an_update_ended_the_link(): void
    {
        $this->sharedLink($this->artifactId);

        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.isEndedByUpdate', false));

        $this->dispatch(new RenewArtifactLinkLeaseCommand(
            new LinkAddress(self::ORIGIN, LinkDoor::Direct),
            'another-writer',
            60,
            ArtifactLinkLease::currentRevision(),
            'fixture',
        ));

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.isEndedByUpdate', true)
            ->where('review.link', null));
    }

    public function test_it_says_paused_once_the_links_address_stops_running(): void
    {
        $this->sharedLink($this->artifactId);

        $this->dispatch(new PauseArtifactLinksCommand());

        $this->get(route('artifacts.share', [$this->artifactId, 1]))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('review.address', null)
                ->where('review.link.isPaused', true),
        );
    }

    public function test_while_links_are_off_it_offers_an_owner_to_turn_them_on(): void
    {
        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->makeOwner($this->person);

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.isOff', true)
            ->where('review.offReason', null)
            ->has('review.turnOn'));

        $this->signIn($this->newActor());

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.turnOn', null)
            ->where('review.offReason', __('artifacts.link.refused.owner_only')));
    }

    public function test_while_the_viewer_is_being_built_it_says_so_and_offers_nothing(): void
    {
        $route = route('artifacts.share', [$this->artifactId, 1]);

        $this->makeOwner($this->person);
        $this->writeReport('building-artifact-viewer', now()->getTimestamp()."\n");

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.turnOn', null)
            ->where('review.offReason', __('artifacts.link.still_building')));

        $this->travel(3)->hours();

        $this->get($route)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.offReason', null)
            ->has('review.turnOn'));
    }

    public function test_a_viewer_that_runs_is_offered_whatever_an_install_said(): void
    {
        $this->makeOwner($this->person);
        $this->writeReport('building-artifact-viewer', now()->getTimestamp()."\n");
        $this->writeServices(['artifact-viewer' => ['1.00%', '10MiB']]);

        $this->get(route('artifacts.share', [$this->artifactId, 1]))->assertInertia(
            static fn (AssertableInertia $page) => $page->has('review.turnOn'),
        );
    }

    public function test_where_sharing_stands_listens_only_for_the_review(): void
    {
        $address = route('artifacts.share', [$this->artifactId, 1]);

        $this->assertSame(['ArtifactReviewEvent'], $this->groupsListenedFor($address, 'review'));
    }
}
