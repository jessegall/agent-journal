<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a version cannot be installed.
 */
final class ExtensionInstallRefused extends DomainRefusal
{
    /**
     * Refuses a journal that cannot install extensions yet, with the reason.
     */
    public static function unsupported(string $reason): self
    {
        return new self('extension.unsupported', $reason);
    }

    /**
     * Refuses a version that lacks a migration the kept data went through.
     */
    public static function olderThanData(): self
    {
        $words = __('core.engine.extensions.install_refused.older_than_data');

        return new self('extension.older_than_data', $words);
    }

    /**
     * Refuses a version that does not fit this journal.
     */
    public static function doesNotFit(): self
    {
        return new self('extension.does_not_fit', __('core.engine.extensions.install_refused.does_not_fit'));
    }

    /**
     * The extension has nothing newer than what runs.
     */
    public static function nothingNewer(): self
    {
        return new self('extension.nothing_newer', __('core.engine.extensions.install_refused.nothing_newer'));
    }

    /**
     * The install ended without the extension, for this reason.
     */
    public static function failed(string $reason): self
    {
        return new self('extension.install_failed', $reason);
    }
}
