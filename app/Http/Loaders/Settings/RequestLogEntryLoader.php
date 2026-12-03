<?php

declare(strict_types=1);

namespace App\Http\Loaders\Settings;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Data\RequestLogEntryInput;
use App\Http\Requests\Log\RequestMask;
use App\Http\Requests\Log\Resources\RequestLogEntryData;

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
