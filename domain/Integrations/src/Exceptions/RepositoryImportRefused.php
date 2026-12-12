<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a repository import is refused; it has a refusal code.
 */
final class RepositoryImportRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a repository name that is not owner/name.
     */
    public static function invalidRepository(string $value): self
    {
        return new self('import.invalid_repository', "A repository is written as owner/name, not \"{$value}\".");
    }

    /**
     * The refusal for a repository the account cannot read.
     */
    public static function unreadable(string $repository): self
    {
        return new self('import.unreadable', "The account cannot read {$repository}.");
    }

    /**
     * The refusal when GitHub does not list the account's repositories.
     */
    public static function listingFailed(): self
    {
        return new self('import.listing_failed', 'GitHub did not answer. Try again.');
    }

    /**
     * The refusal for a change the import's status does not allow.
     */
    public static function notAllowed(int $number, string $status): self
    {
        return new self('import.not_allowed', "Import {$number} cannot move to {$status} now.");
    }
}
