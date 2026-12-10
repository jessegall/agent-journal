<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

/**
 * What a problem is about: an installation service the updater gave up on, or an error the app's own scripts raised
 * in the owner's browser.
 *
 * @deprecated
 */
enum ProblemType: string
{
    case InstallationService = 'installation-service';
    case BrowserError = 'browser-error';

    /**
     * Whether the problem scan checks this subject again: a browser error is reported once and stays open; the owner
     * may ignore it.
     */
    public function isScanned(): bool
    {
        return $this === self::InstallationService;
    }
}
