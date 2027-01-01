<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ShareSectionData;
use App\Http\Dialogs\Contracts\ShareAddressSource;
use App\Http\Dialogs\Contracts\ShareSectionSource;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Events\ArtifactLinkEvent;
use Domain\Artifacts\Events\ArtifactReviewEvent;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Http\Data\ArtifactLinkStateData;
use Domain\Artifacts\Http\Data\ArtifactShareData;
use Domain\Artifacts\Http\Data\ArtifactSharingData;
use Domain\Artifacts\Http\Data\ReleaseReviewData;
use Domain\Artifacts\Http\Resolvers\ReviewReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\ReleaseLabel;
use Domain\Artifacts\Support\StillRules;
use Override;

/**
 * The part of the share dialog of an artifact about sharing it with anyone who has a link.
 */
final readonly class ArtifactShareSection implements ShareSectionSource
{
    public function __construct(
        private Journal $journal,
        private CurrentActor $viewer,
        private ArtifactPolicy $policy,
        private ReviewReader $reviews,
        private StillRules $rules,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sectionFor(RecordReference $record): Option
    {
        foreach ($this->linkableArtifactOf($record) as $artifact) {
            foreach ($this->addresses() as $address) {
                $component = PageComponentData::ofPage(self::class, 'components/share/PublicLinkSection');
                $content = $this->contentFor($artifact, $this->addressData($address)->ofArtifactAt($artifact->version));

                return new Some($this->sectionOf($component, $content));
            }
        }

        return new None();
    }

    /**
     * The choice of the public link, saying until when its link opens and whether one is being made.
     */
    private function sectionOf(PageComponentData $component, ArtifactShareData $content): ShareSectionData
    {
        $link = $content->sharing->flatMap(static fn (ArtifactSharingData $sharing): Option => $sharing->link);

        return new ShareSectionData(
            $component,
            $content,
            __('artifacts.frontend.share.public_link'),
            $this->lineOf($link),
            Icon::Link,
            $link->filterNot(static fn (ArtifactLinkStateData $open): bool => $open->isPaused)
                ->flatMap(static fn (ArtifactLinkStateData $open): Option => $open->endsAt),
            $content->copy->filter(static fn (ReleaseReviewData $release): bool => $release->isMine
                && $release->state->is(ReleaseState::Preparing))->isDefined(),
        );
    }

    /**
     * What the choice of the public link says while nothing of it ends at a time.
     *
     * @param  Option<ArtifactLinkStateData>  $link
     * @return string
     */
    private function lineOf(Option $link = new None()): string
    {
        $isOpenForGood = $link->filterNot(static fn (ArtifactLinkStateData $open): bool => $open->isPaused)
            ->filter(static fn (ArtifactLinkStateData $open): bool => $open->endsAt->isEmpty())
            ->isDefined();

        if ($isOpenForGood) {
            return __('artifacts.frontend.share.active_for_good');
        }

        return __('artifacts.frontend.share.public_link_line');
    }

    /**
     * The content with where sharing of the newest version stands, when there is one.
     */
    private function contentFor(Artifact $artifact, ArtifactShareData $content): ArtifactShareData
    {
        if ($artifact->version === 0) {
            return $content;
        }

        $groups = [ArtifactLinkEvent::class, ArtifactReviewEvent::class, ArtifactScreenEvent::class];
        $followed = DataResolver::broadcastNamesAt($groups, [RecordReference::of($artifact)]);

        $shared = $content->withSharing(
            $this->reviews->sharingOf($artifact),
            $this->reviews->actionsFor($artifact, $artifact->version),
            $this->reviews->copyOf($artifact, $artifact->version),
            $followed,
        );

        foreach ($artifact->versionNumbered($artifact->version) as $version) {
            return $this->withScreensOf($artifact, $version, $shared);
        }

        return $shared;
    }

    /**
     * The content with how many screens of the version are drawn, and what goes out of it.
     */
    private function withScreensOf(
        Artifact $artifact,
        ArtifactVersion $version,
        ArtifactShareData $content,
    ): ArtifactShareData {
        $screens = ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();
        $rules = $this->rules->number();

        $drawn = $screens->reject(static fn (ArtifactScreen $screen): bool => $screen->isWaiting()
            || $screen->isStale($rules));

        $names = $screens->map(static fn (ArtifactScreen $screen): string => ReleaseLabel::orElse(
            $screen->title,
            $screen->name,
        ))->values()->all();

        $files = $version->files()->keys()->values()->all();

        $goesOut = __('artifacts.share.goes_out', [
            'screens' => trans_choice('artifacts.share.screens', $screens->count()),
            'files' => trans_choice('artifacts.share.files', count($files)),
        ]);

        $all = $content->withScreens($drawn->count(), $names, $files, $goesOut, $version->isInteractive());

        foreach ($this->reviews->inProgressOf($artifact, $screens->values()->all()) as $inProgress) {
            return $all->withInProgress($inProgress);
        }

        return $all;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pageOf(RecordReference $record, int $version): Option
    {
        return $this->artifactOf($record)
            ->filter(static fn (Artifact $artifact): bool => $artifact->versions()->numbered($version)->exists())
            ->map(static fn (Artifact $artifact): string => route('artifacts.version', [$artifact->id, $version]));
    }

    /**
     * The artifact of the reference; none for another type of record.
     *
     * @param  RecordReference  $record
     * @return Option<Artifact>
     */
    private function artifactOf(RecordReference $record): Option
    {
        if (! $record->isOf(Artifact::class)) {
            return new None();
        }

        return Artifact::findById($record->id);
    }

    /**
     * The artifact of the reference when whoever looks may share it by link.
     *
     * @param  RecordReference  $record
     * @return Option<Artifact>
     */
    private function linkableArtifactOf(RecordReference $record): Option
    {
        return $this->artifactOf($record)
            ->filter(fn (Artifact $artifact): bool => $this->policy->use($this->viewer->actor(), $artifact));
    }

    /**
     * What the dialog of an artifact says about the address as it is.
     */
    private function addressData(ShareAddressSource $address): ArtifactShareData
    {
        $read = $address->read();

        return ArtifactShareData::from([
            'address' => $read->address,
            'tunnels' => $read->tunnels,
            'restriction' => $read->restriction,
            'setUpHref' => $read->setUpHref,
        ]);
    }

    /**
     * Where the public address comes from.
     *
     * @return list<ShareAddressSource>
     */
    private function addresses(): array
    {
        return $this->journal->extensions()->implementing(ShareAddressSource::class)->make();
    }
}
