<?php

declare(strict_types=1);

namespace App\Http\Loaders\Settings;

use App\Models\Requests\RequestLogEntry;
use App\Requests\Data\RequestLogEntryData;
use App\Requests\Data\RequestLogEntryInput;
use App\Requests\RequestMask;

/**
 * One request of the log opened whole for the Settings page, with the mark its masked values carry.
 */
final readonly class RequestLogEntryLoader
{
    public function __invoke(RequestLogEntryInput $input): RequestLogEntryData
    {
        return RequestLogEntryData::fromRequestLogEntry(RequestLogEntry::findWithId($input->id), RequestMask::MASKED);
    }
}
