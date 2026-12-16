<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Contracts\PassingRefusal;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Override;

/**
 * Refuses a start while its provider image is still being built; the start is tried again once it is ready.
 */
final class ProgramImagePreparing extends DomainRefusal implements PassingRefusal
{
    /**
     * As long as building an image may take, with the wait for a worker.
     */
    private const int SECONDS_TO_WAIT = 35 * 60;

    /**
     * The refusal of a start whose image is not built yet.
     */
    public static function refusal(): self
    {
        return new self('program_image.preparing', __('core.engine.drivers.program_image_preparing.refusal'));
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
