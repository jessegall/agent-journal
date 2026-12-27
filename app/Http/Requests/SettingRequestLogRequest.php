<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\RequestLog\Models\RequestLogEntry;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the section with the served requests, and the one its address names when that is open in the panel.
 */
#[Scoped]
class SettingRequestLogRequest extends SettingRequest
{
    /**
     * The served request the address names; not found when it does not exist.
     */
    public function record(): RequestLogEntry
    {
        return once(fn (): RequestLogEntry => RequestLogEntry::query()->findOrFail($this->entryId()));
    }

    /**
     * The id of the served request the address names; blank for the section alone.
     */
    public function entryId(): string
    {
        return (string) $this->route('entry');
    }
}
