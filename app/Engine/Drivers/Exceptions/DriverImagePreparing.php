<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use Override;

/**
 * Refuses a start while its provider image is still being built; the start is tried again once it is ready.
 */
final class DriverImagePreparing extends StartNotReady
{
    /**
     * As long as building an image may take, with the wait for a worker.
     */
    private const int SECONDS_UNTIL_READY = 35 * 60;

    /**
     * The refusal of a start whose image is not built yet.
     */
    public static function refusal(): self
    {
        return new self('driver_image.preparing', __('core.engine.drivers.driver_image_preparing.refusal'));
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
