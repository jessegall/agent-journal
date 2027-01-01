<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\PublicLinks;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Support\OwnerCheck;
use Domain\Artifacts\Commands\SwitchVisitorComments\SwitchVisitorCommentsCommand;
use Domain\Artifacts\Commands\SwitchVisitorPlay\SwitchVisitorPlayCommand;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Http\Data\ArtifactLinkStateData;
use Domain\Artifacts\Http\Data\ArtifactShareActionsData;
use Domain\Artifacts\Http\Data\ArtifactSharingData;
use Domain\Artifacts\Http\Data\ReleaseReviewData;
use Domain\Artifacts\Http\Data\ShareInProgressData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\ReleaseLabel;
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
        private UrlGenerator $urls,
        private Factory $disks,
        private Settings $settings,
        private OwnerCheck $owner,
        private UpdateFolder $folder,
        private ActorNameReader $names,
    ) {}

    /**
     * What the page of one version can do.
     */
    public function actionsFor(Artifact $artifact, int $version): ArtifactShareActionsData
    {
        return ArtifactShareActionsData::from([
            'version' => $version,
            'prepare' => $this->prepareAction($artifact, ['version' => $version]),
            'turnOn' => $this->turnOnAction($artifact),
            'issueHref' => $this->urls->route('artifacts.links.issue', $artifact->id),
            'endHref' => $this->urls->route('artifacts.links.end', $artifact->id),
            'showHref' => $this->urls->route('artifacts.links.show', $artifact->id),
            'comments' => $this->commentsAction($artifact),
            'plays' => $this->playsAction($artifact),
            'previewHref' => $this->urls->route('artifacts.releases.preview', $artifact->id),
        ]);
    }

    /**
     * What the dialog says while screens of the newest version are worked on; none while none are.
     *
     * @param  Artifact  $artifact
     * @param  list<ArtifactScreen>  $screens  those of the newest version
     * @return Option<ShareInProgressData>
     */
    public function inProgressOf(Artifact $artifact, array $screens): Option
    {
        $marked = array_filter(
            $screens,
            static fn (ArtifactScreen $screen): bool => $artifact->workerOn($screen->name)->isDefined(),
        );

        if ($marked === []) {
            return new None();
        }

        $names = array_map(static fn (ArtifactScreen $screen): string => ReleaseLabel::orElse(
            $screen->title,
            $screen->name,
        ), $marked);

        $finishedVersion = $artifact->finishedVersion();

        return new Some(new ShareInProgressData(
            __('artifacts.share.in_progress', ['screens' => implode(', ', $names)]),
            $finishedVersion,
            $finishedVersion->map($this->shareOf($artifact, ?)),
        ));
    }

    /**
     * The address links open at and the link the artifact has.
     */
    public function sharingOf(Artifact $artifact): ArtifactSharingData
    {
        $link = ArtifactLink::findById($artifact->id);
        $open = $link->filter(static fn (ArtifactLink $link): bool => $link->secret_digest->isDefined());
        $release = $open->flatMap(static fn (ArtifactLink $link): Option => $link->release_id);

        $address = ArtifactLinkLease::runningAddress()->map(
            static fn (LinkAddress $running): string => $running->origin,
        );

        $isOff = ! $this->settings->switchOf(PublicLinks::ON_SETTING);
        $offReason = $isOff ? $this->whyNotTurnedOnHere() : new None();

        return ArtifactSharingData::from([
            'address' => $address,
            'link' => $open->flatMap($this->stateOf(?, $address)),
            'generation' => $link->map(static fn (ArtifactLink $link): int => $link->generation)->getOrElse(0),
            'limitResetsAt' => $release->flatMap($this->limitOf(...)),
            'isEndedByUpdate' => $link->flatMap(static fn (ArtifactLink $link): Option => $link->end_reason)
                ->filter(static fn (LinkEndReason $reason): bool => $reason === LinkEndReason::Updated)
                ->isDefined(),
            'isOff' => $isOff,
            'canTurnOn' => $isOff && $offReason->isEmpty(),
            'offReason' => $offReason,
        ]);
    }

    /**
     * The review that is open for the artifact, or the person's last that made no copy.
     *
     * @param  Artifact  $artifact
     * @param  int  $version
     * @return Option<ReleaseReviewData>
     */
    public function copyOf(Artifact $artifact, int $version): Option
    {
        return ArtifactRelease::currentFor($artifact, $this->viewer->actor())
            ->map($this->reviewDataOf(?, $artifact, $version));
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

        $isRunning = array_any(
            $containers,
            static fn (ReportedContainer $container): bool => $container->runs(self::VIEWER),
        );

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
     * The press that switches comments of visitors to the other side.
     */
    private function commentsAction(Artifact $artifact): PageActionData
    {
        $isOpen = ArtifactLink::findById($artifact->id)
            ->filter(static fn (ArtifactLink $link): bool => $link->comments_open)
            ->isDefined();

        return PageActionData::ofCommand(
            __('artifacts.frontend.review.comments'),
            SwitchVisitorCommentsCommand::class,
            $artifact->id,
            [
                'isOpen' => $isOpen ? 0 : 1,
                ...ReaderActionAddress::STAYING,
            ],
        );
    }

    /**
     * The press that switches Play of visitors to the other side.
     */
    private function playsAction(Artifact $artifact): PageActionData
    {
        $link = ArtifactLink::findById($artifact->id);
        $isOn = $link->filter(static fn (ArtifactLink $shown): bool => $shown->plays)->isDefined();
        $generation = $link->map(static fn (ArtifactLink $shown): int => $shown->generation)->getOrElse(0);

        return PageActionData::ofCommand(
            __('artifacts.frontend.review.plays'),
            SwitchVisitorPlayCommand::class,
            $artifact->id,
            [
                'plays' => $isOn ? 0 : 1,
                'generation' => $generation,
                ...ReaderActionAddress::STAYING,
            ],
        );
    }

    /**
     * The press that turns links on.
     */
    private function turnOnAction(Artifact $artifact): PageActionData
    {
        $href = $this->urls->route('artifacts.links.turn_on', $artifact->id);

        // Turning links on changes a setting, which the link does not listen for, so the press asks for it.
        return PageActionData::post(__('artifacts.frontend.review.turn_on'), $href, ['sharing']);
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
     * The press that starts a review of an earlier version, in place of the review that is open.
     */
    private function shareOf(Artifact $artifact, int $version): PageActionData
    {
        $open = ArtifactRelease::currentFor($artifact, $this->viewer->actor());

        $replaces = $open->map(static fn (ArtifactRelease $release): array => ['replaces' => $release->id])
            ->getOrElse([]);

        $href = $this->urls->route('artifacts.releases.create', [
            'artifact' => $artifact->id,
            'version' => $version,
            ...$replaces,
        ]);

        return PageActionData::post(__('artifacts.share.finished', ['version' => $version]), $href);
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
                'endsAt' => Option::fromValue($link->expires_at)
                    ->map(static fn (Carbon $end): string => $end->utc()->toIso8601String()),
                'isTemporary' => $release->door->is(LinkDoor::Tunnel),
                'asksPassword' => $link->password_digest->isDefined(),
                'canBeShown' => $link->secret_reference->isDefined(),
                'takesComments' => $link->comments_open,
                'plays' => $link->plays,
                'canPlay' => $release->play()->isDefined(),
                'isPreviewed' => $release->isPreviewedBy($this->viewer->actor()),
                'releaseId' => $release->id,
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
     * Whether the release is of the person's own copy.
     */
    private function isMine(ArtifactRelease $release): bool
    {
        return $release->reviewer_actor_id === $this->viewer->actor()->actorId();
    }

    /**
     * The review as the share dialog shows it.
     */
    private function reviewDataOf(ArtifactRelease $release, Artifact $artifact, int $version): ReleaseReviewData
    {
        $isMine = $this->isMine($release);

        return ReleaseReviewData::from([
            'id' => $release->id,
            'version' => $release->version,
            'origin' => $release->origin,
            'isMine' => $isMine,
            'isPreviewed' => $release->isPreviewedBy($this->viewer->actor()),
            'discard' => $this->prepareAction($artifact, [
                'version' => $version,
                'replaces' => $release->id,
            ]),
            'state' => $release->state,
            'fault' => $release->fault->map(static fn ($fault): string => $fault->label()),
            'manifest' => $release->manifest_hash->map(static fn (string $hash): string => $hash),
        ]);
    }

    /**
     * When each limited copy starts again, as the summary gives them.
     *
     * @return array<array-key, int>
     */
    private function limits(): array
    {
        $summary = $this->disks->disk('artifact-viewer')->get('summary');

        if (! is_string($summary)) {
            return [];
        }

        return array_filter((array) json_decode($summary, true), is_int(...));
    }

    /**
     * Whether a limit starts again later than now.
     */
    private static function isAhead(int $until): bool
    {
        return $until > Carbon::now()->timestamp;
    }

    /**
     * The time as the page reads it.
     */
    private static function timeOf(int $until): string
    {
        return Carbon::createFromTimestampUTC($until)->toIso8601String();
    }
}
