<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

/**
 * The code of an invite and the key of a link: 256 random bits, of which only the digest is ever stored.
 */
final readonly class LinkSecret
{
    /**
     * How a secret is written, in the letters an address may hold.
     */
    public const string PATTERN = '[A-Za-z0-9_-]{43}';

    /**
     * The random bytes of a secret.
     */
    private const int BYTES = 32;

    /**
     * A new secret.
     */
    public static function make(): string
    {
        $encoded = base64_encode(random_bytes(self::BYTES));
        $safe = strtr($encoded, '+/', '-_');

        return rtrim($safe, '=');
    }

    /**
     * What is stored of a secret, from which nobody can make it again.
     */
    public static function digestOf(string $secret): string
    {
        return hash('sha256', $secret);
    }
}
