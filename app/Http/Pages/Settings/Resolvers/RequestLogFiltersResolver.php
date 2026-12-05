<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;

/**
 * The filters the request log's address carries, so the log opens, reloads and goes Back under the same filters.
 *
 * @extends Resolver<RequestLogPageInput|null>
 */
final class RequestLogFiltersResolver extends Resolver
{
    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
    ) {}

    public function resolve(): RequestLogPageInput|null
    {
        if ($this->settings->section() !== RequestLogResolver::SECTION) {
            return null;
        }

        return $this->filters->toData();
    }
}
