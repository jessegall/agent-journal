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
use App\Http\Dialogs\Contracts\ShareSectionSource;
use Domain\Artifacts\Contracts\ArtifactLinkAddress;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Events\ArtifactReviewEvent;
use Domain\Artifacts\Http\Data\ArtifactLinkStateData;
use Domain\Artifacts\Http\Data\ArtifactReviewData;
use Domain\Artifacts\Http\Data\ReleaseReviewData;
use Domain\Artifacts\Http\Data\ArtifactShareData;
use Domain\Artifacts\Http\Resolvers\ReviewReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Policies\ArtifactPolicy;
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
                $content = $this->contentFor($artifact, $address->read()->ofArtifactAt($artifact->version));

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
        $link = $content->review->flatMap(static fn (ArtifactReviewData $review): Option => $review->link);
        $copy = $content->review->flatMap(static fn (ArtifactReviewData $review): Option => $review->copy);

        return new ShareSectionData(
            $component,
            $content,
            __('artifacts.frontend.share.public_link'),
            __('artifacts.frontend.share.public_link_line'),
            Icon::Link,
            $link->filterNot(static fn (ArtifactLinkStateData $open): bool => $open->isPaused)
                ->map(static fn (ArtifactLinkStateData $open): string => $open->endsAt),
            $copy->filter(static fn (ReleaseReviewData $release): bool => $release->isMine
                && $release->state->is(ReleaseState::Preparing))->isDefined(),
        );
    }

    /**
     * The content with where sharing of the newest version stands, when there is one.
     */
    private function contentFor(Artifact $artifact, ArtifactShareData $content): ArtifactShareData
    {
        if ($artifact->version === 0) {
            return $content;
        }

        $followed = DataResolver::broadcastNamesAt([ArtifactReviewEvent::class], [RecordReference::of($artifact)]);

        return $content->withSharing($this->reviews->reviewOf($artifact, $artifact->version), $followed);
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
     * Where the public address comes from.
     *
     * @return list<ArtifactLinkAddress>
     */
    private function addresses(): array
    {
        return $this->journal->extensions()->implementing(ArtifactLinkAddress::class)->make();
    }
}
