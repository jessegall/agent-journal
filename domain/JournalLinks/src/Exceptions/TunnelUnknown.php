<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when no service of the journal goes by a name.
 */
final class TunnelUnknown extends DomainRefusal
{
    public static function named(string $provider): self
    {
        return new self('journal_tunnel.unknown', __('journal-links.tunnel.unknown', ['name' => $provider]));
    }
}
