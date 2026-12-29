<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when an extension cannot be uninstalled or its data deleted.
 */
final class ExtensionRemovalRefused extends DomainRefusal
{
    /**
     * Refuses a journal that cannot take extensions away yet, with the reason.
     */
    public static function unsupported(string $reason): self
    {
        return new self('extension.removal_unsupported', $reason);
    }

    /**
     * Refuses to uninstall what is not installed.
     */
    public static function notInstalled(): self
    {
        return new self('extension.not_installed', __('core.engine.extensions.removal_refused.not_installed'));
    }

    /**
     * Refuses to delete the data of an extension that is installed.
     */
    public static function stillInstalled(): self
    {
        return new self('extension.still_installed', __('core.engine.extensions.removal_refused.still_installed'));
    }

    /**
     * Refuses to delete data where none is kept.
     */
    public static function nothingKept(): self
    {
        return new self('extension.nothing_kept', __('core.engine.extensions.removal_refused.nothing_kept'));
    }

    /**
     * Refuses an extension another one needs, by its name.
     */
    public static function neededBy(string $title): self
    {
        $words = __('core.engine.extensions.removal_refused.needed_by', ['name' => $title]);

        return new self('extension.needed_by', $words);
    }
}
