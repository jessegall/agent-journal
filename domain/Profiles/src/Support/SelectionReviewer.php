<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Dto\SelectionReview;
use Domain\Profiles\Enums\SelectionMode;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\Data\ToolkitManifestData;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * Reviews a Save of a profile's kits against the catalogue as it is now: the manifest it keeps, and a fingerprint over
 * what it does, the version it was made from, that manifest and the current version of every key it reaches.
 */
final readonly class SelectionReviewer
{
    public function __construct(private ToolkitsApi $toolkits) {}

    /**
     * The review of the Save for the profile, of the kits it chose as their names were resolved; a Save without the
     * fingerprint its author saw, as an agent's, stands as its own.
     *
     * @param  ProfileResource  $profile
     * @param  SaveToolkitSelectionData  $data
     * @return SelectionReview
     */
    public function review(ProfileResource $profile, SaveToolkitSelectionData $data): SelectionReview
    {
        $manifest = $this->manifestOf($profile, $data);
        $newestVersions = $this->toolkits->newestVersionsOf($manifest->keys());

        $fingerprint = self::digestOf([
            'mode' => $data->mode,
            'profile' => $profile->id,
            'version' => $data->version,
            'restore' => $data->restoreVersion,
            'manifest' => $manifest->digest,
            'newestVersions' => $newestVersions,
        ]);

        $givenFingerprint = $data->preview instanceof Optional ? $fingerprint : $data->preview;

        $arrangement = array_map(self::keyOf(...), $data->chosen);

        return new SelectionReview(
            profileId: $profile->id,
            profileName: $profile->name,
            mode: $data->mode,
            expectedVersion: $data->version,
            manifest: $manifest,
            arrangement: $arrangement,
            restoreVersion: $data->restoreVersion,
            fingerprint: $fingerprint,
            givenFingerprint: $givenFingerprint,
        );
    }

    /**
     * The manifest the Save keeps: the chosen kits for a Save or a draft, nothing for a discard, and the pins of the
     * earlier choice resolved against today's catalogue for a restore.
     *
     * @param  ProfileResource  $profile
     * @param  SaveToolkitSelectionData  $data
     * @return ToolkitManifestData
     */
    private function manifestOf(ProfileResource $profile, SaveToolkitSelectionData $data): ToolkitManifestData
    {
        $kept = match ($data->mode) {
            SelectionMode::Save, SelectionMode::Draft => $data->chosen,
            SelectionMode::Discard => [],
            SelectionMode::Restore => self::restoredPins($profile, $data->restoreVersion),
        };

        return $this->toolkits->manifestOf($kept);
    }

    /**
     * The kits an earlier choice of the profile chose.
     *
     * @param  ProfileResource  $profile
     * @param  int  $number
     * @return list<string>
     *
     * @throws ProfileRefused
     */
    private static function restoredPins(ProfileResource $profile, int $number): array
    {
        $choice = ToolkitSelection::query()
            ->forProfile($profile->id)
            ->option()
            ->flatMap(static fn (ToolkitSelection $selection) => $selection->firstChoicesNumbered($number))
            ->getOrThrow(ProfileRefused::noToolkitChoice($number));

        return $choice->manifest->pins();
    }

    /**
     * The key of a toolkit named by key or as key@version.
     */
    private static function keyOf(string $name): string
    {
        return Str::before($name, '@');
    }

    /**
     * The fingerprint of the values a Save was reviewed with.
     *
     * @param  array<string, mixed>  $values
     * @return string
     */
    private static function digestOf(array $values): string
    {
        $json = json_encode($values, JSON_THROW_ON_ERROR);

        return hash('sha256', $json);
    }
}
