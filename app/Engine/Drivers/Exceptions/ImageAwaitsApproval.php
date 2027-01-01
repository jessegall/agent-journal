<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

/**
 * Refuses a start while its image may not run until a user says yes; the start is tried again once one did.
 */
final class ImageAwaitsApproval extends ImageNotReady
{
    /**
     * The refusal of a start, with what has to be approved.
     */
    public static function refusal(string $message): self
    {
        return new self('driver_image.awaits_approval', $message);
    }
}
