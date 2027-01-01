<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Dto\ImageBuildOutcome;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * An agent's unfinished request for a selection of toolkits on an image.
 */
final class ImageBuildWaitData extends JournalData
{
    /**
     * @param  string  $actorId
     * @param  string  $selectionDigest
     * @param  list<string>  $providers
     * @param  Option<ImageBuildFailureData>  $failure
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $selectionDigest,
        public readonly array $providers,
        #[WithCast(OptionCast::class, ImageBuildFailureData::class)]
        public readonly Option $failure = new None(),
    ) {}

    /**
     * Whether this request still waits for the provider's build of the selection.
     */
    public function awaits(string $selectionDigest, string $provider): bool
    {
        return $this->selectionDigest === $selectionDigest && in_array($provider, $this->providers, true);
    }

    /**
     * Whether this provider's outcome closes part of the agent's request.
     */
    public function matches(ImageBuildOutcome $outcome): bool
    {
        return in_array($this->actorId, $outcome->actorIds, true)
            && $this->awaits($outcome->selectionDigest, $outcome->provider);
    }

    /**
     * The request after one provider ended, with the first failure if there was one.
     */
    public function after(ImageBuildOutcome $outcome): self
    {
        $providers = array_values(array_diff($this->providers, [$outcome->provider]));

        return clone ($this, [
            'providers' => $providers,
            'failure' => $this->failure->orElse($outcome->failure),
        ]);
    }
}
