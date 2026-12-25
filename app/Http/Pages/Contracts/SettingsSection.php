<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A section a domain adds to the journal's own ones in the settings, with a page of its own.
 */
interface SettingsSection
{
    /**
     * The name of the route of its page.
     */
    public function routeName(): string;

    /**
     * What it is called.
     */
    public function label(): string;

    /**
     * Whether the user sees it.
     */
    public function isShown(): bool;

    /**
     * Whether something in it waits for the user.
     */
    public function needsUser(): bool;
}
