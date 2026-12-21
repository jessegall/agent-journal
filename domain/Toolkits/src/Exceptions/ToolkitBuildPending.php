<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Drivers\Exceptions\StartNotReady;
use Override;

/**
 * Refuses a start while the image with the agent's programs is still being built; the start is tried
 * again once it is ready.
 */
final class ToolkitBuildPending extends StartNotReady
{
    /**
     * As long as a build may take, with the wait for a worker.
     */
    private const int SECONDS_UNTIL_READY = 35 * 60;

    /**
     * The refusal of a start on the image.
     */
    public static function forStart(): self
    {
        return new self('toolkit.build_pending', __('toolkits.refused.build_pending'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsUntilReady(): int
    {
        return self::SECONDS_UNTIL_READY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waitsForImage(): bool
    {
        return true;
    }
}
