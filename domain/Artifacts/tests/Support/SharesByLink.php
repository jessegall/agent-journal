<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Models\User;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Shares published artifacts by link: a leased address, reviewed copies and the person who shares.
 */
trait SharesByLink
{
    use SeedsAccounts;
    use ShowsScreens;

    private const string ORIGIN = 'https://journal.example';

    /**
     * Has the user sign in, and the journal act as them.
     */
    private function signIn(Actor&User $user): void
    {
        $this->actingAs($user);

        $this->current()->actAs($user);
    }

    /**
     * Leases the address, as the keeper does.
     */
    private function lease(string $origin = self::ORIGIN, LinkDoor $door = LinkDoor::Direct, int $seconds = 60): void
    {
        $this->dispatch(new RenewArtifactLinkLeaseCommand(
            new LinkAddress($origin, $door),
            $this->app->make(ReleaseRules::class)->number(),
            $seconds,
            ArtifactLinkLease::currentRevision(),
            'fixture',
            ReleaseRules::OLDEST_SAFE_COPY,
        ));
    }

    /**
     * A copy of version 1 of the artifact that waits for approval, as the signed-in person starts one.
     */
    private function preparedRelease(string $artifactId, int $version = 1): ArtifactRelease
    {
        $replaces = ArtifactRelease::query()->forArtifact($artifactId)->pending()->option()
            ->map(static fn (ArtifactRelease $pending): string => $pending->id);

        $release = $this->dispatch(new PrepareArtifactReleaseCommand($artifactId, $version, $replaces));

        return ArtifactRelease::query()->findOrFail($release->id);
    }

    /**
     * A copy whose files are made, so it can be approved.
     */
    private function readyRelease(string $artifactId): ArtifactRelease
    {
        return ArtifactRelease::query()->findOrFail($this->preparedRelease($artifactId)->id);
    }

    /**
     * What a person approves for the copy.
     */
    private function approval(
        ArtifactRelease $release,
        string $secret = 'first secret',
        int $generation = 0,
        LinkLifetime $lifetime = LinkLifetime::Week,
        string|null $operationId = null,
        Option $passwordDigest = new None(),
        Option $secretKept = new None(),
        bool $plays = false,
    ): LinkIssue {
        return new LinkIssue(
            $release->id,
            $release->manifest_hash->getOrElse(str_repeat('a', 64)),
            hash('sha256', $secret),
            $lifetime,
            $generation,
            $operationId ?? (string) Str::uuid(),
            $passwordDigest,
            $secretKept,
            $plays,
        );
    }

    /**
     * Issues a link to the artifact, with an address leased and a copy reviewed.
     */
    private function sharedLink(string $artifactId, string $secret = 'first secret'): ArtifactLinkReceiptData
    {
        $this->lease();

        $release = $this->readyRelease($artifactId);

        $generation = ArtifactLink::query()->whereKey($artifactId)->option()
            ->map(static fn (ArtifactLink $link): int => $link->generation)
            ->getOrElse(0);

        return $this->dispatch(new IssueArtifactLinkCommand($artifactId, $this->approval($release, $secret, $generation)));
    }

    /**
     * The id of a design with two screens that can be played, published by an agent of the signed-in person.
     */
    private function playableArtifact(): string
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, 'Checkout')->id;

        $this->publish($agent, $id, 0, [
            $this->index('home', 'done'),
            [
                'path' => 'screens/home.html',
                'text' => '<button data-screen="done">Pay</button>',
            ],
            [
                'path' => 'screens/done.html',
                'text' => '<h1>Paid</h1>',
            ],
        ]);

        return $id;
    }

    /**
     * Notes on the copy that its playing file was sent to the person who previews it.
     */
    #[WritesRecords('The note of a preview, which only the viewer writes')]
    private function previewed(ArtifactRelease $release): void
    {
        ArtifactRelease::query()->whereKey($release->id)->update([
            'previewed_at' => now(),
            'previewer_actor_id' => $release->reviewer_actor_id,
        ]);
    }

    /**
     * The link of the artifact as it is stored.
     */
    private function linkOf(string $artifactId): ArtifactLink
    {
        return ArtifactLink::query()->findOrFail($artifactId);
    }
}
