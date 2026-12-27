<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\SystemLog\Models\SystemLogEntry;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page about one entry of the system log.
 */
#[Scoped]
final class SettingSystemLogShowRequest extends SettingRequest
{
    /**
     * The entry the address names; not found when it does not exist.
     */
    public function record(): SystemLogEntry
    {
        return once(fn (): SystemLogEntry => SystemLogEntry::query()->findOrFail($this->entryId()));
    }

    /**
     * The id of the entry the address names.
     */
    public function entryId(): string
    {
        return (string) $this->route('entry');
    }
}
