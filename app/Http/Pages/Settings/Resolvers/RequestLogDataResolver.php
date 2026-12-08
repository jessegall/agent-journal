<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\RequestLogPageReader;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The newest page of the request log under the filters the address names, while its section is open.
 *
 * @extends PageDataResolver<RequestLogPageData|null>
 */
#[Scoped]
final class RequestLogDataResolver extends PageDataResolver
{
    public const string SECTION = 'request-log';

    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPageReader $pages,
    ) {}

    protected function resolveValue(): RequestLogPageData|null
    {
        if ($this->settings->section() !== self::SECTION) {
            return null;
        }

        $this->reading->mark();
        $filter = $this->filters->toData();

        return $this->pages->newest($filter);
    }
}
