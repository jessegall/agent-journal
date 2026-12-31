<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The one-time code of the door's page, which the journal's page sends from another site.
 */
#[Scoped]
final class OpenPlayPageRequest extends PlayTicketRequest
{
    /**
     * Whether a page of another site opens it in a frame of its own.
     */
    public function isFromAnotherSite(): bool
    {
        return $this->comesAs('cross-site', 'iframe');
    }

    /**
     * The brands the browser names itself with.
     */
    public function brands(): string
    {
        return (string) $this->header('Sec-CH-UA');
    }
}
