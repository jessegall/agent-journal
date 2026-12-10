<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use App\Deprecated\Http\Requests\Log\RequestLogRequest;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The filters the request log's address carries, so the log opens, reloads and goes Back under the same filters.
 *
 * @extends PageDataResolver<RequestLogPageInput|null>
 */
#[Scoped]
final class RequestLogFiltersDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
    ) {}

    protected function resolveValue(): RequestLogPageInput|null
    {
        if (! $this->settings->isRequestLogOpen()) {
            return null;
        }

        return $this->filters->toData();
    }
}
