<?php

declare(strict_types=1);

namespace Tests\Fixtures\Agents;

use App\Hosts\Contracts\DockerImageVerifier;
use App\Support\AgentImage;
use Illuminate\Contracts\Container\Container;

/**
 * The image record of a test journal: the mock agent image the test host runs is the one verified image.
 */
final readonly class VerifiedTestHostImage implements DockerImageVerifier
{
    public function __construct(private Container $container) {}

    /**
     * The agent image the journal runs, as it resolves it from its settings, is the verified one: the test host's own,
     * or a played scenario's.
     */
    public function isVerified(string $imageReference): bool
    {
        return $imageReference === $this->container->make(AgentImage::class)->reference;
    }
}
