<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Contracts;

/**
 * What every part of the journal may ask about the installation it runs in: where it is reached, which version it runs
 * and whether it is hosted or a development install. The frontend's app context is built from it.
 *
 * @deprecated
 */
interface AppContext
{
    /**
     * Whether the journal is reached from elsewhere, not on this machine itself.
     */
    public function isHosted(): bool;

    /**
     * The host the journal is reached at, such as journal.example.com or 127.0.0.1.
     */
    public function host(): string;

    /**
     * The version the journal runs, as it is shown.
     */
    public function version(): string;

    /**
     * Whether this is a development install.
     */
    public function isDevelopment(): bool;
}
