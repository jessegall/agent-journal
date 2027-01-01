<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Models\User;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use App\Engine\Sharing\Dto\LinkAddress;
use Domain\Artifacts\Dto\LinkIssue;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseRules;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;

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
     * The link of the artifact as it is stored.
     */
    private function linkOf(string $artifactId): ArtifactLink
    {
        return ArtifactLink::query()->findOrFail($artifactId);
    }
}
