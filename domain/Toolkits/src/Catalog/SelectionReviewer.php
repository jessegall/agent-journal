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
use Spatie\LaravelData\Optional;

/**
 * Reviews a Save of a profile's kits against the catalogue as it is now: the manifest it keeps, and a fingerprint over
 * what it does, the version it was made from, that manifest and the current version of every key it reaches.
 */
final readonly class SelectionReviewer
{
    public function __construct(
        private ToolkitResolver $resolver,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * The review of the Save for the profile, of the kits it chose as their names were resolved; a Save without the
     * fingerprint its author saw, as an agent's, stands as its own.
     *
     * @param  ProfileResource  $profile
     * @param  SaveToolkitSelectionData  $data
     * @param  list<EntryReferenceData>  $chosen
     * @return SelectionReview
     *
     * @throws ToolkitRefused
     */
    public function review(ProfileResource $profile, SaveToolkitSelectionData $data, array $chosen): SelectionReview
    {
        $manifest = $this->manifestOf($profile, $data, $chosen);

        $fingerprint = ToolkitDigest::of([
            'mode' => $data->mode,
            'profile' => $profile->id,
            'version' => $data->version,
            'restore' => $data->restoreVersion,
            'manifest' => $manifest->digest,
            'heads' => $this->catalogue->headsOf($manifest->keys()),
        ]);

        $givenFingerprint = $data->preview instanceof Optional ? $fingerprint : $data->preview;

        return SelectionReview::from([
            'profileId' => $profile->id,
            'profileName' => $profile->name,
            'mode' => $data->mode,
            'expectedVersion' => $data->version,
            'manifest' => $manifest,
            'arrangement' => array_map(static fn (EntryReferenceData $kit): string => $kit->key, $chosen),
            'restoreVersion' => $data->restoreVersion,
            'fingerprint' => $fingerprint,
            'givenFingerprint' => $givenFingerprint,
        ]);
    }

    /**
     * The manifest the Save keeps: the chosen kits for a Save or a draft, nothing for a discard, and the pins of the
     * earlier choice resolved against today's catalogue for a restore.
     *
     * @param  ProfileResource  $profile
     * @param  SaveToolkitSelectionData  $data
     * @param  list<EntryReferenceData>  $chosen
     * @return ToolkitManifestData
     *
     * @throws ToolkitRefused
     */
    private function manifestOf(
        ProfileResource $profile,
        SaveToolkitSelectionData $data,
        array $chosen,
    ): ToolkitManifestData {
        $kept = match ($data->mode) {
            SelectionMode::Save, SelectionMode::Draft => $chosen,
            SelectionMode::Discard => [],
            SelectionMode::Restore => $this->restoredChoice($profile, $data->restoreVersion),
        };

        return $this->resolver->resolve($kept, $this->catalogue->entries(...));
    }

    /**
     * The kits an earlier choice of the profile chose.
     *
     * @param  ProfileResource  $profile
     * @param  int  $number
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
