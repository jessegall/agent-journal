<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Catalogue\ToolkitDigest;

/**
 * What a build is for: the Docker machine and platform, the driver and the key and digest of its image, and the
 * versions of the step renderer and the check policy.
 */
final class BuildTargetData extends JournalData
{
    public function __construct(
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $provider,
        public readonly string $providerDigest,
        public readonly string $providerImage,
        public readonly string $renderer,
        public readonly string $policy,
    ) {}

    /**
     * The driver and the Docker host it was built for, as one text; builds with the same can take each other's place.
     */
    public function platformKey(): string
    {
        return "{$this->provider} {$this->machine} {$this->platform}";
    }

    /**
     * The digest of all seven facts.
     */
    public function digest(): string
    {
        return ToolkitDigest::of($this->toArray());
    }
}
