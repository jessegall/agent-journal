<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The line in a terminal gets its script, with the code in the address.
 */
#[Scoped]
final class TunnelLineShowRequest extends TunnelLineRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function code(): string
    {
        return (string) $this->route('code');
    }
}
