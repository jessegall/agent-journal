<?php

declare(strict_types=1);

namespace App\Engine\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Storage that a newer version of the journal made, with the refusal code a caller answers by.
 */
final class StorageFormatRefused extends DomainRefusal
{
    /**
     * Refuses storage in a format this version does not know.
     */
    public static function newer(): self
    {
        return new self('storage_format.newer', __('core.engine.projects.storage_format_refused.newer'));
    }
}
