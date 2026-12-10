<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageData;
use App\Deprecated\Http\Requests\Log\RequestLogPageReader;
use App\Deprecated\Http\Requests\Log\RequestLogReading;
use App\Deprecated\Http\Requests\Log\RequestLogRequest;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The newest page of the request log under the filters the address names, while its section is open.
 *
 * @extends PageDataResolver<RequestLogPageData|null>
 */
#[Scoped]
final class RequestLogDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPageReader $pages,
    ) {}

    protected function resolveValue(): RequestLogPageData|null
    {
        if (! $this->settings->isRequestLogOpen()) {
            return null;
        }

        $this->reading->mark();

        return $this->pages->newest($this->filters->toData());
    }
}
