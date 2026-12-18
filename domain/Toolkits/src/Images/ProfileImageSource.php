<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Models\ToolkitBuild;
use Override;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Gives an agent the checked image of its profile, with the programs of the toolkits the profile has on.
 */
final readonly class ProfileImageSource implements AgentImageSource
{
    public function __construct(private ProfilesApi $profiles, private VerifiedProgramReader $programs) {}

    /**
     * {@inheritDoc}
     *
     * A session that ran on an image keeps it, whatever its profile has on now.
     */
    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        if ($pin->isDefined()) {
            return $pin->filter(self::isMadeHere(...));
        }

        return $this->profiles
            ->offeredForAgent($actor->getKey())
            ->flatMap(fn (ProfileResource $profile): Option => $this->programs->imageOf($profile->id, $provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function protectedImages(array $digests): array
    {
        $images = [];

        foreach (ToolkitBuild::query()->inUse()->publishing($digests)->get() as $build) {
            foreach ($build->publishedImage() as $image) {
                $images[$image->imageDigest] = $image->imageDigest;
            }
        }

        return array_values($images);
    }

    /**
     * Whether an attempt of a build here made the image; never for an image with no proof of checks.
     */
    private static function isMadeHere(ProgramImageData $receipt): bool
    {
        foreach ($receipt->proofDigest as $proofDigest) {
            return ToolkitBuild::query()->withProof($proofDigest)->exists();
        }

        return false;
    }
}
