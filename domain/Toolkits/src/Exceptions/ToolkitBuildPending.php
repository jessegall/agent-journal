<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Bus\Contracts\PassingRefusal;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Override;

/**
 * Refuses a start while the image with the programs of the agent's profile is still being built; the start is tried
 * again once it is ready.
 */
final class ToolkitBuildPending extends DomainRefusal implements PassingRefusal
{
    /**
     * As long as a build may take, with the wait for a worker.
     */
    private const int SECONDS_TO_WAIT = 35 * 60;

    /**
     * The refusal of a start on the profile's image.
     */
    public static function forStart(): self
    {
        return new self('toolkit.build_pending', __('toolkits.refused.build_pending'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsToWait(): int
    {
        return self::SECONDS_TO_WAIT;
    }
}
