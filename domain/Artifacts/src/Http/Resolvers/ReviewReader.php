<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Data\PageActionData;
use App\Http\Support\OwnerCheck;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Http\Data\ArtifactLinkStateData;
use Domain\Artifacts\Http\Data\ArtifactReviewData;
use Domain\Artifacts\Http\Data\ReleaseFileData;
use Domain\Artifacts\Http\Data\ReleaseReviewData;
use Domain\Artifacts\Http\Data\ReleaseWordsData;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Carbon;

/**
 * Reads where sharing of an artifact stands.
 */
final readonly class ReviewReader
{
    /**
     * The service that shows shared copies.
     */
    private const string VIEWER = 'artifact-viewer';

    public function __construct(
        private CurrentActor $viewer,
        private ReleaseDisk $disk,
        private UrlGenerator $urls,
        private Factory $disks,
        private Settings $settings,
        private OwnerCheck $owner,
        private UpdateFolder $folder,
        private ActorNameReader $names,
        #[Config('artifacts.tunnel_period_bytes')]
        private int $tunnelPeriodBytes,
    ) {}

    /**
     * The address links open at, the link the artifact has and the review of it.
     */
    public function reviewOf(Artifact $artifact, int $version): ArtifactReviewData
    {
        $link = ArtifactLink::findById($artifact->id);
        $open = $link->filter(static fn (ArtifactLink $link): bool => $link->secret_digest->isDefined());
        $release = $open->flatMap(static fn (ArtifactLink $link): Option => $link->release_id);

        $address = ArtifactLinkLease::runningAddress()->map(static fn (LinkAddress $running): string => $running->origin);

        $isOff = ! $this->settings->switchOf(ArtifactLink::ON_SETTING);
        $offReason = $isOff ? $this->whyNotTurnedOnHere() : new None();

        return ArtifactReviewData::from([
            'address' => $address,
            'link' => $open->flatMap($this->stateOf(?, $address)),
            'generation' => $link->map(static fn (ArtifactLink $link): int => $link->generation)->getOrElse(0),
            'version' => $version,
            'prepare' => $this->prepareAction($artifact, ['version' => $version]),
            'issueHref' => $this->urls->route('artifacts.links.issue', $artifact->id),
            'endHref' => $this->urls->route('artifacts.links.end', $artifact->id),
            'copy' => $this->releaseOf($artifact)->map($this->reviewDataOf(?, $artifact, $version)),
            'limitResetsAt' => $release->flatMap($this->limitOf(...)),
            'isEndedByUpdate' => $link->flatMap(static fn (ArtifactLink $link): Option => $link->end_reason)
                ->filter(static fn (LinkEndReason $reason): bool => $reason === LinkEndReason::Updated)
                ->isDefined(),
            'isOff' => $isOff,
            'turnOn' => $this->turnOnAction($artifact, $isOff && $offReason->isEmpty()),
            'offReason' => $offReason,
            'tunnelAllowance' => $this->tunnelAllowance(),
        ]);
    }

    /**
     * How much one link is read through the tunnel that runs, when a tunnel gives the address.
     *
     * @return Option<string>
     */
    private function tunnelAllowance(): Option
    {
        return ArtifactLinkLease::runningAddress()
            ->filter(static fn (LinkAddress $running): bool => $running->door->is(LinkDoor::Tunnel))
            ->map(fn (): string => intdiv($this->tunnelPeriodBytes, 4_000_000).' MB');
    }

    /**
     * Why whoever looks cannot turn links on: the program that shows them is being built or does not run, or they are
     * no owner.
     *
     * @return Option<string>
     */
    private function whyNotTurnedOnHere(): Option
    {
        $containers = $this->folder->containers();
        $isRunning = array_any($containers, static fn (ReportedContainer $container): bool => $container->runs(self::VIEWER));

        if (! $isRunning && $this->folder->isBuilding(self::VIEWER)) {
            return new Some(__('artifacts.link.still_building'));
        }

        if ($containers !== [] && ! $isRunning) {
            return new Some(__('artifacts.link.not_running'));
        }

        if (! $this->owner->passes()) {
            return new Some(__('artifacts.link.refused.owner_only'));
        }

        return new None();
    }

    /**
     * The press that turns links on, when whoever looks can.
     *
     * @param  Artifact  $artifact
     * @param  bool  $isOffered
     * @return Option<PageActionData>
     */
    private function turnOnAction(Artifact $artifact, bool $isOffered): Option
    {
        if (! $isOffered) {
            return new None();
        }

        $href = $this->urls->route('artifacts.links.turn_on', $artifact->id);

        // Turning links on changes a setting, which the review does not listen for, so the press asks for it.
        return new Some(PageActionData::post(__('artifacts.frontend.review.turn_on'), $href, ['review']));
    }

    /**
     * The press that starts a review.
     *
     * @param  Artifact  $artifact
     * @param  array<string, int|string>  $values  the version, and the review it takes the place of
     * @return PageActionData
     */
    private function prepareAction(Artifact $artifact, array $values): PageActionData
    {
        $href = $this->urls->route('artifacts.releases.create', [
            'artifact' => $artifact->id,
            ...$values,
        ]);

        return PageActionData::post(__('artifacts.frontend.review.start'), $href);
    }

    /**
     * The open link as the page shows it, paused while its own address is not the one that runs.
     *
     * @param  ArtifactLink  $link
     * @param  Option<string>  $running
     * @return Option<ArtifactLinkStateData>
     */
    private function stateOf(ArtifactLink $link, Option $running = new None()): Option
    {
        return $link->release_id->flatMap(ArtifactRelease::findById(...))
            ->map(fn (ArtifactRelease $release): ArtifactLinkStateData => ArtifactLinkStateData::from([
                'sharedBy' => $this->names->nameOrGone($link->issuer_actor_id),
                'version' => $release->version,
                'origin' => $release->origin,
                'endsAt' => $link->expires_at->utc()->toIso8601String(),
                'isTemporary' => $release->door->is(LinkDoor::Tunnel),
                'isPaused' => ! $running->isSameAs(new Some($release->origin)),
            ]));
    }

    /**
     * The reset time for the current copy when it has reached a viewer limit.
     *
     * @param  string  $releaseId
     * @return Option<string>
     */
    private function limitOf(string $releaseId): Option
    {
        return Option::fromArraysValue($this->limits(), $releaseId)
            ->filter(self::isAhead(...))
            ->map(self::timeOf(...));
    }

    /**
     * The words of each file of the person's own copy.
     *
     * @param  Artifact  $artifact
     * @return list<ReleaseWordsData>
     */
    public function wordsOf(Artifact $artifact): array
    {
        foreach ($this->releaseOf($artifact) as $release) {
            if (! $this->isMine($release)) {
                return [];
            }

            return array_map($this->wordsOfScreen($release->id, ?), ArtifactReleaseScreen::screensOf($release->id));
        }

        return [];
    }

    /**
     * The review that is open for the artifact, or else the person's last that made no copy while it lasts.
     *
     * @param  Artifact  $artifact
     * @return Option<ArtifactRelease>
     */
    private function releaseOf(Artifact $artifact): Option
    {
        $open = ArtifactRelease::query()->forArtifact($artifact->id)->reviewOpen()->pending()->option();

        if ($open->isDefined()) {
            return $open;
        }

        return ArtifactRelease::query()->forArtifact($artifact->id)->reviewOpen()
            ->where('state', ReleaseState::Failed)->where('reviewer_actor_id', $this->viewer->actor()->actorId())
            ->orderByDesc('id')->option();
    }

    /**
     * Whether the release is of the person's own copy.
     */
    private function isMine(ArtifactRelease $release): bool
    {
        return $release->reviewer_actor_id === $this->viewer->actor()->actorId();
    }

    /**
     * The review as the page shows it; the files of another person's review are not included.
     */
    private function reviewDataOf(ArtifactRelease $release, Artifact $artifact, int $version): ReleaseReviewData
    {
        $isMine = $this->isMine($release);

        return ReleaseReviewData::from([
            'id' => $release->id,
            'version' => $release->version,
            'origin' => $release->origin,
            'isMine' => $isMine,
            'discard' => $this->prepareAction($artifact, ['version' => $version, 'replaces' => $release->id]),
            'state' => $release->state,
            'fault' => $release->fault->map(static fn ($fault): string => $fault->label()),
            'title' => $release->title,
            'manifest' => $release->manifest_hash->map(static fn (string $hash): string => $hash),
            'holdsSystem' => $release->holds_system,
            'labelsHref' => $this->urls->route('artifacts.releases.labels', [$release->artifact_id, $release->id]),
            'files' => $this->files($isMine, $release),
        ]);
    }

    /**
     * @param  ArtifactRelease  $release
     * @return list<ReleaseFileData>
     */
    private function filesOf(ArtifactRelease $release): array
    {
        return array_map(fn ($screen): ReleaseFileData => ReleaseFileData::from([
            'position' => $screen->position,
            'caption' => $screen->caption,
            'frame' => ScreenFrameData::from([
                'address' => $this->urls->route('artifacts.releases.screen', [$release->id, $screen->position], false),
                'title' => $screen->caption,
                'width' => $screen->width,
                'height' => $screen->height,
            ]),
            'fileHref' => $this->urls->route('artifacts.releases.file', [
                $release->artifact_id,
                $release->id,
                $screen->position,
            ]),
        ]), ArtifactReleaseScreen::screensOf($release->id));
    }

    /**
     * The files of the release, for its maker only.
     *
     * @param  bool  $isMine
     * @param  ArtifactRelease  $release
     * @return list<ReleaseFileData>
     */
    private function files(bool $isMine, ArtifactRelease $release): array
    {
        if (! $isMine) {
            return [];
        }

        return $this->filesOf($release);
    }

    /**
     * When each limited copy starts again, as the summary gives them.
     *
     * @return array<array-key, mixed>
     */
    private function limits(): array
    {
        $summary = $this->disks->disk('artifact-viewer')->get('summary');

        if (! is_string($summary)) {
            return [];
        }

        return (array) json_decode($summary, true);
    }

    /**
     * Whether a limit starts again later than now.
     */
    private static function isAhead(mixed $until): bool
    {
        return is_int($until) && $until > Carbon::now()->timestamp;
    }

    /**
     * The time as the page reads it.
     */
    private static function timeOf(int $until): string
    {
        return Carbon::createFromTimestampUTC($until)->toIso8601String();
    }

    /**
     * The caption and words of the screen of the release.
     */
    private function wordsOfScreen(string $releaseId, ReleaseScreen $screen): ReleaseWordsData
    {
        return ReleaseWordsData::from([
            'position' => $screen->position,
            'caption' => $screen->caption,
            'words' => $this->disk->words($releaseId, $screen->position)
                ->map(json_decode(?, true))
                ->getOrElse([]),
        ]);
    }
}
