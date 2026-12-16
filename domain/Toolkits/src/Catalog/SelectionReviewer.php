<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\SelectionReview;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitSelection;

/**
 * Reviews a Save of a profile's kits against the catalogue as it is now: the manifest it keeps, and a fingerprint over
 * what it does, the version it was made from, that manifest and the current version of every key it reaches.
 */
final readonly class SelectionReviewer
{
    public function __construct(
        private ToolkitResolver $resolver,
        private CatalogEntrySource $catalog,
    ) {}

    /**
     * The review of the Save for the profile.
     *
     * @throws ToolkitRefused
     */
    public function review(ProfileResource $profile, SaveToolkitSelectionData $data): SelectionReview
    {
        $manifest = $this->manifestOf($profile, $data);

        $fingerprint = ToolkitDigest::of([
            'mode' => $data->mode,
            'profile' => $profile->id,
            'version' => $data->version,
            'restore' => $data->restoreVersion,
            'manifest' => $manifest->digest,
            'heads' => $this->catalog->headsOf($manifest->keys()),
        ]);

        return SelectionReview::from([
            'profileId' => $profile->id,
            'profileName' => $profile->name,
            'mode' => $data->mode,
            'expectedVersion' => $data->version,
            'manifest' => $manifest,
            'arrangement' => array_map(static fn (EntryReferenceData $kit): string => $kit->key, $data->chosen),
            'restoreVersion' => $data->restoreVersion,
            'fingerprint' => $fingerprint,
            'givenFingerprint' => $data->preview,
        ]);
    }

    /**
     * The manifest the Save keeps: the chosen kits for a Save or a draft, nothing for a discard, and the pins of the
     * earlier choice resolved against today's catalogue for a restore.
     *
     * @throws ToolkitRefused
     */
    private function manifestOf(ProfileResource $profile, SaveToolkitSelectionData $data): ToolkitManifestData
    {
        $chosen = match ($data->mode) {
            SelectionMode::Save, SelectionMode::Draft => $data->chosen,
            SelectionMode::Discard => [],
            SelectionMode::Restore => $this->restoredChoice($profile, $data->restoreVersion),
        };

        return $this->resolver->resolve($chosen, $this->catalog->entries(...));
    }

    /**
     * The kits an earlier choice of the profile chose.
     *
     * @return list<EntryReferenceData>
     *
     * @throws ToolkitRefused
     */
    private function restoredChoice(ProfileResource $profile, int $number): array
    {
        $choice = ToolkitSelection::query()
            ->forProfile($profile->id)
            ->option()
            ->flatMap(static fn (ToolkitSelection $selection) => $selection->firstChoicesNumbered($number))
            ->getOrThrow(ToolkitRefused::noChoice($number));

        return $choice->manifest->chosen;
    }
}
