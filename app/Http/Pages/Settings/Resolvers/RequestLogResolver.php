<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Loaders\Settings\RequestLogPageLoader;
use App\Http\Pages\Resolver;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;

/**
 * The newest page of the request log under the filters the address names, while its section is open.
 *
 * @extends Resolver<RequestLogPageData|null>
 */
final class RequestLogResolver extends Resolver
{
    public const string SECTION = 'request-log';

    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPageLoader $pages,
    ) {}

    public function resolve(): RequestLogPageData|null
    {
        if ($this->settings->section() !== self::SECTION) {
            return null;
        }

        $this->reading->mark();
        $filter = $this->filters->toData();

        return ($this->pages)($filter);
    }
}
