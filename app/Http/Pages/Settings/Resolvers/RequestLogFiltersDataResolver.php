<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;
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
        if ($this->settings->section() !== RequestLogDataResolver::SECTION) {
            return null;
        }

        return $this->filters->toData();
    }
}
