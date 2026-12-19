<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Override;

/**
 * Gives an agent the checked image with the programs of the toolkits chosen for it.
 */
final readonly class ToolkitImageSource implements AgentImageSource
{
    public function __construct(private ToolkitChoiceReader $choices, private VerifiedProgramReader $programs) {}

    /**
     * {@inheritDoc}
     *
     * A session that ran on an image keeps it, whatever is chosen for the agent now.
     */
    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        if ($pin->isDefined()) {
            return $pin->filter(self::isMadeHere(...));
        }

        return $this->choices->pinsOfActor($actor->actorId())->flatMap($this->programs->imageOf(?, $provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function protectedImages(array $digests): array
    {
        $images = [];

        $applied = $this->choices->appliedDigests();

        foreach (ToolkitBuild::query()->forSelections($applied)->publishing($digests)->get() as $build) {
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
        return $receipt->proofDigest->map(self::hasProof(...))->getOrElse(false);
    }

    /**
     * Whether an attempt of a build here proved the image with the digest.
     */
    private static function hasProof(string $proofDigest): bool
    {
        return ToolkitBuild::query()->withProof($proofDigest)->exists();
    }
}
