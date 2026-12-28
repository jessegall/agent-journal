<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use SensitiveParameter;

/**
 * Issues terminal credentials and gives the digest stored for a credential.
 */
final readonly class TerminalSecret
{
    /**
     * A new secret for a terminal, shown only to the client receiving it.
     */
    public static function issue(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * The digest of a terminal credential, as it is kept by the journal.
     */
    public static function digestOf(#[SensitiveParameter] string $secret): string
    {
        return hash('sha256', $secret);
    }
}
