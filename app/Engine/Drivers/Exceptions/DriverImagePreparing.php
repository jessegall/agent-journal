<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

/**
 * Refuses a start while its provider image is still being built; the start is tried again once it is ready.
 */
final class DriverImagePreparing extends ImageNotReady
{
    /**
     * The refusal of a start whose image is not built yet.
     */
    public static function refusal(): self
    {
        return new self('driver_image.preparing', __('core.engine.drivers.driver_image_preparing.refusal'));
    }
}
