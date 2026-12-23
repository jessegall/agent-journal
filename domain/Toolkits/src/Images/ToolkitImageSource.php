<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Override;

/**
 * Gives an agent the checked image of the last good build of the image its record picked.
 */
final readonly class ToolkitImageSource implements AgentImageSource
{
    public function __construct(private ToolkitChoiceReader $choices, private VerifiedProgramReader $programs) {}

    /**
     * {@inheritDoc}
     *
     * A session that ran on an image keeps it, whatever is chosen for the agent now; an agent whose image has no good
     * build yet starts on the driver's own image.
     */
    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        if ($pin->isDefined()) {
            return $pin->filter(self::isMadeHere(...));
        }

        return $this->choices
            ->imageOfActor($actor->actorId())
            ->filter(static fn (ToolkitImage $image): bool => $image->isLive())
            ->flatMap(fn (ToolkitImage $image): Option => $this->programs->imageOf($image->live_pins, $provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function protectedImages(array $digests): array
    {
        $images = [];

        foreach (ToolkitBuild::query()->forSelections($this->liveDigests())->publishing($digests)->get() as $build) {
            foreach ($build->publishedImage() as $image) {
                $images[$image->imageDigest] = $image->imageDigest;
            }
        }

        return array_values($images);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forgottenImages(array $names): array
    {
        $idByName = [];

        foreach ($names as $name) {
            foreach (ToolkitImage::idInBuildName($name) as $id) {
                $idByName[$name] = $id;
            }
        }

        $presentIds = ToolkitImage::query()->whereKey(array_values($idByName))->pluck('id')->all();

        return array_keys(array_diff($idByName, $presentIds));
    }

    /**
     * Whether an attempt of a build here made the image; never for an image with no proof of checks.
     */
    private static function isMadeHere(DriverImageData $receipt): bool
    {
        return $receipt->proofDigest->map(self::hasProof(...))->getOrElse(false);
    }

    /**
     * Whether an attempt of a build here proved the image with the digest.
     */
    private static function hasProof(string $proofDigest): bool
    {
        return ToolkitBuild::query()->withProof($proofDigest)->exists();
    }

    /**
     * The digests of the selections the images are live with.
     *
     * @return list<string>
     */
    private function liveDigests(): array
    {
        $digests = [];

        foreach (ToolkitImage::query()->live()->get() as $image) {
            foreach ($image->live_digest as $digest) {
                $digests[] = $digest;
            }
        }

        return $digests;
    }
}
