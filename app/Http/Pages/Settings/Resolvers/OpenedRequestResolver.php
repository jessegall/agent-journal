<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Models\RequestLogEntry;
use App\Http\Pages\Resolver;
use App\Http\Requests\Log\Data\RequestLogEntryData;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestMask;
use App\Http\Requests\Settings\SettingsRequest;

/**
 * The request of the log the address opens beside the list, whole, with the mark its masked values carry.
 *
 * @extends Resolver<RequestLogEntryData|null>
 */
final class OpenedRequestResolver extends Resolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly RequestLogReading $reading,
    ) {}

    public function resolve(): RequestLogEntryData|null
    {
        $id = $this->request->openedRequestId();

        if ($id === null) {
            return null;
        }

        $this->reading->mark();

        return RequestLogEntryData::fromRequestLogEntry(RequestLogEntry::findWithId($id), RequestMask::MASKED);
    }
}
