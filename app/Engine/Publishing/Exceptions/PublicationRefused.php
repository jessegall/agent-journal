<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A file the journal would give an agent that may not be published.
 */
final class PublicationRefused extends DomainRefusal
{
    /**
     * A destination that leaves its root or names a folder or file no agent file may be.
     */
    public static function path(string $path): self
    {
        return new self('publication.path', __('core.engine.publishing.publication_refused.path', ['path' => $path]));
    }

    /**
     * Two files that claim one destination, also when they differ only in capitals.
     */
    public static function duplicate(string $path): self
    {
        return new self('publication.duplicate', __('core.engine.publishing.publication_refused.duplicate', [
            'path' => $path,
        ]));
    }

    /**
     * Refused when the agent's files could not be switched to the new version, which stays unused.
     */
    public static function notSelected(string $digest): self
    {
        return new self('publication.not_selected', __('core.engine.publishing.publication_refused.not_selected', [
            'version' => $digest,
        ]));
    }
}
