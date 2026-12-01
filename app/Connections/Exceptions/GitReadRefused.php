<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;
use Throwable;

/**
 * A private repository read the journal will not make, refused before any credential is read.
 */
final class GitReadRefused extends RuntimeException
{
    /**
     * @use ThrowsLater<GitReadRefused>
     */
    use ThrowsLater;

    public static function noLease(): self
    {
        return new self('This transfer holds no live lease.');
    }

    public static function leaseIssued(): self
    {
        return new self('This attempt\'s transfer was revoked; try the import again.');
    }

    public static function noJournalAddress(): self
    {
        return new self('A private import needs the address its clone reaches the journal at, and none is set.');
    }

    public static function stale(): self
    {
        return new self('The import or its account changed since the transfer began.');
    }

    public static function operation(string $what): self
    {
        return new self("Only a clone's discovery and upload-pack reads pass, not {$what}.");
    }

    public static function unreadablePacking(Throwable $cause): self
    {
        return new self('A packed negotiation must be gzip and unpack within the body limit.', previous: $cause);
    }

    public static function bodyTooLarge(int $limit): self
    {
        return new self("A negotiation body holds at most {$limit} bytes.");
    }
}
