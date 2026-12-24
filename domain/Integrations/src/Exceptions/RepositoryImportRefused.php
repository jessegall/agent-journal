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
     * The refusal for a repository the account cannot read.
     */
    public static function unreadable(string $repository): self
    {
        return new self(
            'import.unreadable',
            __('integrations.repository_import_refused.unreadable', ['repository' => $repository]),
            'repository',
        );
    }

    /**
     * The refusal of a repository without a commit, which has nothing to clone.
     */
    public static function empty(string $repository): self
    {
        return new self(
            'import.empty',
            __('integrations.repository_import_refused.empty', ['repository' => $repository]),
            'repository',
        );
    }

    /**
     * The refusal of a branch the repository does not have, or no longer.
     */
    public static function branchGone(string $repository, string $branch): self
    {
        return new self(
            'import.branch_gone',
            __('integrations.repository_import_refused.branch_gone', [
                'branch' => $branch,
                'repository' => $repository,
            ]),
            'branch',
        );
    }

    /**
     * The refusal when GitHub does not list the account's repositories or the branches of one.
     */
    public static function listingFailed(): self
    {
        return new self(
            'import.listing_failed',
            __('integrations.repository_import_refused.listing_failed'),
            'repository',
        );
    }

    /**
     * The refusal of a token GitHub no longer accepts, such as one that expired.
     */
    public static function tokenExpired(): self
    {
        return new self(
            'import.token_expired',
            __('integrations.repository_import_refused.token_expired'),
            'repository',
        );
    }

    /**
     * The refusal for a change the import's status does not allow.
     */
    public static function notAllowed(int $number, string $status): self
    {
        return new self('import.not_allowed', __('integrations.repository_import_refused.not_allowed', [
            'number' => $number,
            'status' => $status,
        ]));
    }
}
