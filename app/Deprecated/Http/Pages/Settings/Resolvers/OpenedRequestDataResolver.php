<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Log\Data\RequestLogEntryData;
use App\Deprecated\Http\Requests\Log\RequestLogReading;
use App\Deprecated\Http\Requests\Log\RequestMask;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use App\Deprecated\Resolvers\Http\RequestLogEntryResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the log the address opens beside the list, whole, with the mark its masked values carry.
 *
 * @extends PageDataResolver<RequestLogEntryData|null>
 */
#[Scoped]
final class OpenedRequestDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly RequestLogReading $reading,
    ) {}

    protected function resolveValue(): RequestLogEntryData|null
    {
        $id = $this->request->openedRequestId();

        if ($id === null) {
            return null;
        }

        $this->reading->mark();

        $entry = RequestLogEntryResolver::withId($id)->resolve();

        return RequestLogEntryData::fromRequestLogEntry($entry, RequestMask::MASKED);
    }
}
