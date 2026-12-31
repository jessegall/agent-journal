<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The one-time code of a frame, which the door's own page sends into it.
 */
#[Scoped]
final class OpenPlayScreenRequest extends PlayTicketRequest
{
    /**
     * Whether the door's own page sends it into its frame.
     */
    public function isFromOwnPage(): bool
    {
        return $this->comesAs('same-origin', 'iframe') && $this->senderOrigin() === $this->getSchemeAndHttpHost();
    }
}
