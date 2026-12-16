<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A domain that gives agents images with programs of its own.
 */
interface AgentImageSourceProvider
{
    /**
     * The domain's image sources.
     *
     * @return list<class-string<AgentImageSource>>
     */
    public function agentImageSources(): array;
}
