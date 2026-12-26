<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Refuses the start of an agent while an image it needs is still being built.
 */
abstract class ImageNotReady extends StartNotReady
{
    /**
     * As long as building an image may take, with the wait for a worker.
     */
    private const int SECONDS_UNTIL_READY = 35 * 60;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsUntilReady(): Option
    {
        return new Some(self::SECONDS_UNTIL_READY);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function step(): StartStep
    {
        return StartStep::BuildImage;
    }
}
