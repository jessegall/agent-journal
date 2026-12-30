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
use App\Http\Data\ShareSectionData;
use App\Http\Dialogs\Contracts\ShareSectionSource;
use Domain\Artifacts\Contracts\ArtifactLinkAddress;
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
                $content = $address->read()->ofArtifactAt($artifact->version);

                return new Some(new ShareSectionData($component, $content));
            }
        }

        return new None();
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
