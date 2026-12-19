<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A change to a built image was refused because whoever made it no longer holds it, or the image is not in a state the
 * change can follow.
 */
final class ProgramImageRefused extends DomainRefusal
{
    /**
     * Refuses a change by someone other than who reserved the image.
     */
    public static function notOwner(string $tag): self
    {
        return new self('program_image.not_owner', __('core.engine.sessions.program_image_refused.not_owner', [
            'tag' => $tag,
        ]));
    }

    /**
     * Refuses a change made after the reservation ran out.
     */
    public static function expired(string $tag): self
    {
        return new self('program_image.expired', __('core.engine.sessions.program_image_refused.expired', [
            'tag' => $tag,
        ]));
    }

    /**
     * Refuses a change made under an older generation of the reservation.
     */
    public static function staleGeneration(string $tag): self
    {
        return new self('program_image.stale', __('core.engine.sessions.program_image_refused.stale', ['tag' => $tag]));
    }

    /**
     * Refuses a change that needs an image the inventory does not hold, or one in another state.
     */
    public static function missing(string $tag): self
    {
        return new self('program_image.missing', __('core.engine.sessions.program_image_refused.missing', [
            'tag' => $tag,
        ]));
    }
}
