<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a repository import is refused.
 */
final class RepositoryImportRefused extends DomainRefusal
{
    /**
     * The refusal for a repository name that is not owner/name.
     */
    public static function invalidRepository(string $value): self
    {
        return new self('import.invalid_repository', "A repository is written as owner/name, not \"{$value}\".", 'repository');
    }

    /**
     * The refusal for a repository the account cannot read.
     */
    public static function unreadable(string $repository): self
    {
        return new self('import.unreadable', "The account cannot read {$repository}.", 'repository');
    }

    /**
     * The refusal when GitHub does not list the account's repositories.
     */
    public static function listingFailed(): self
    {
        return new self('import.listing_failed', 'GitHub did not answer. Try again.', 'repository');
    }

    /**
     * The refusal for a change the import's status does not allow.
     */
    public static function notAllowed(int $number, string $status): self
    {
        return new self('import.not_allowed', "Import {$number} cannot move to {$status} now.");
    }
}
