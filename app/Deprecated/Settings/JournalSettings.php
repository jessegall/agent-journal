<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\StoredSettingSet;

/**
 * Every owner's stored settings, read once at the start of a request or job and rebound when a setting changes; it
 * never reads the database itself, so a handler and the classes it uses read settings from memory.
 *
 * @deprecated
 */
final readonly class JournalSettings
{
    /**
     * @param  array<string, StoredSettingSet>  $owners  by owner
     */
    public function __construct(private array $owners) {}

    /**
     * The stored settings of the owner.
     *
     * @throws SettingHandleUnknown when no such owner registered settings
     */
    public function ofOwner(string $owner): StoredSettingSet
    {
        return $this->owners[$owner] ?? throw SettingHandleUnknown::owner($owner);
    }
}
