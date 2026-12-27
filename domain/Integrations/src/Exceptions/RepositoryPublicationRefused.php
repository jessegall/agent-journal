<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Why a project cannot be published to a new repository.
 */
final class RepositoryPublicationRefused extends DomainRefusal
{
    /**
     * The refusal of a project that has a repository already, or whose files are on a user's machine.
     */
    public static function notPublishable(): self
    {
        return new self(
            'publication.not_publishable',
            __('integrations.repository_publication_refused.not_publishable'),
            'project',
        );
    }

    /**
     * The refusal of a name the account has a repository of already.
     */
    public static function nameTaken(string $name): self
    {
        return new self(
            'publication.name_taken',
            __('integrations.repository_publication_refused.name_taken', ['name' => $name]),
            'name',
        );
    }

    /**
     * The refusal of an account whose token may not make a repository.
     */
    public static function notAllowed(): self
    {
        return new self(
            'publication.not_allowed',
            __('integrations.repository_publication_refused.not_allowed'),
            'account',
        );
    }

    /**
     * The refusal of a group the user of the account may not make a repository in, or that is not there for them.
     */
    public static function notAllowedIn(string $group): self
    {
        return new self(
            'publication.not_allowed_in_group',
            __('integrations.repository_publication_refused.not_allowed_in_group', ['group' => $group]),
            'group',
        );
    }

    /**
     * The refusal of a group at a service that has none.
     */
    public static function withoutGroups(): self
    {
        return new self(
            'publication.without_groups',
            __('integrations.repository_publication_refused.without_groups'),
            'group',
        );
    }

    /**
     * The refusal of a project that is being published now.
     */
    public static function running(): self
    {
        return new self('publication.going_on', __('integrations.repository_publication_refused.going_on'), 'project');
    }

    /**
     * The refusal of a change to a publication that ended.
     */
    public static function ended(): self
    {
        return new self('publication.ended', __('integrations.repository_publication_refused.ended'));
    }
}
