<?php

declare(strict_types=1);

namespace App\Engine\Git\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a link to a repository is refused, in words for the user who gave it.
 */
final class RepositoryLinkRefused extends DomainRefusal
{
    /**
     * Refuses a text that is no link to a repository.
     */
    public static function unreadable(): self
    {
        return new self('repository.link_unreadable', __('core.engine.git.refused.unreadable'), 'link');
    }

    /**
     * Refuses a link that holds a login or a key.
     */
    public static function keyInLink(): self
    {
        return new self('repository.key_in_link', __('core.engine.git.refused.key_in_link'), 'link');
    }
}
