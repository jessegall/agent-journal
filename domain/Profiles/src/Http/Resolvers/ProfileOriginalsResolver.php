<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Http\Data\ShippedPartData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Data\ProfileActionsData;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Profiles\Support\ProfilePartTexts;
use Override;

/**
 * The changed parts of the profile the address names beside what the journal ships.
 *
 * @implements PageResolver<list<ShippedPartData>>
 */
final readonly class ProfileOriginalsResolver implements PageResolver
{
    public function __construct(
        private ProfileRequest $request,
        private ShippedProfiles $shipped,
        private ProfilePartTexts $texts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $profile = $this->request->record();
        $parts = [];

        foreach ($this->shipped->versionOf($profile) as $version) {
            $originalIds = json_decode($version->textOf('skills'), true);

            $parts = ShippedPartData::changedIn(
                $profile,
                $version,
                ProfileActionsData::partLabels(),
                $this->texts->forProfile($profile->id, $originalIds),
                ProfileActionsData::shippedCommands(),
                $profile->id,
            );
        }

        return $parts;
    }
}
