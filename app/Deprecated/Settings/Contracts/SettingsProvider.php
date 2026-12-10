<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Contracts\SettingsDefinition;
/**
 * A domain that declares settings: it returns its own definition object, whose groups hold its declarations.
 *
 * @deprecated
 */
interface SettingsProvider
{
    /**
     * The settings this provider declares.
     */
    public function settings(): SettingsDefinition;
}
