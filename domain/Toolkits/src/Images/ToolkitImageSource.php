<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\ImageAwaitsApproval;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ProposeStoredLines;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Gives an agent the checked image of the last good build of the image its record picked.
 */
final readonly class ToolkitImageSource implements AgentImageSource
{
    public function __construct(
        private ToolkitChoiceReader $choices,
        private VerifiedProgramReader $programs,
        private ToolkitManifestReader $manifests,
        private UnapprovedLinesReader $unapproved,
        private Dispatcher $jobs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        $chosen = $this->choices->imageOfActor($actor->actorId());

        if ($chosen->isEmpty()) {
            return new None();
        }

        return $this->imageFromChoice($chosen->get(), $actor->actorId(), $provider, $pin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sealedImageOf(AccountProvider $provider, DriverImageData $unsealed): Option
    {
        return $this->programs->sealedImageOf($provider, $unsealed);
    }

    /**
     * The checked build of the choice, keeping the previous image if there is no good build to use yet.
     *
     * @param  ToolkitImage  $image
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @param  Option<DriverImageData>  $pin
     * @return Option<DriverImageData>
     */
    private function imageFromChoice(
        ToolkitImage $image,
        string $actorId,
        AccountProvider $provider,
        Option $pin = new None(),
    ): Option {
        if (! $image->isLive()) {
            return $pin;
        }

        // Outside the fallback below: an image with lines that may not run is not stood in for by an earlier one.
        $this->assertLinesApproved($image, $pin);

        try {
            return $this->programs->imageOf($image->live_pins, $provider, $actorId);
        } catch (ImageAwaitsApproval|ToolkitBuildPending|ToolkitRefused $refusal) {
            if ($pin->isEmpty() || $pin->get()->lacksSeal()) {
                throw $refusal;
            }

            $selection = $image->live_digest->get();
            $available = $this->programs->lastGoodImageOf($selection, $provider, $pin->get());

            return $available->orElse($pin);
        }
    }

    /**
     * Refuses an image that runs lines no user approved, and puts them before the users. A saved conversation waits
     * for the yes.
     *
     * @param  ToolkitImage  $image
     * @param  Option<DriverImageData>  $pin
     *
     * @throws ToolkitRefused
     * @throws ImageAwaitsApproval
     */
    private function assertLinesApproved(ToolkitImage $image, Option $pin = new None()): void
    {
        $unapproved = $this->unapproved->readKnown($this->manifests->manifestOf($image->live_pins)->entries);

        if ($unapproved === []) {
            return;
        }

        $this->jobs->dispatch(ProposeStoredLines::of($image->id, $unapproved));

        if ($pin->isDefined()) {
            throw ImageAwaitsApproval::refusal(ToolkitRefused::linesUnapproved($unapproved)->getMessage());
        }

        throw ToolkitRefused::linesUnapproved($unapproved);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function protectedImages(array $digests): array
    {
        $newest = $this->programs->newestGoodImagesOf($this->liveDigests());

        return array_values(array_unique(array_intersect($newest, $digests)));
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
