<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\RequestLogPages;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page of the request log before the request the reload names, under the same filters, read only when the log
 * asks for older requests.
 *
 * @extends PageDataResolver<RequestLogPageData|null>
 */
#[Scoped]
final class OlderRequestsResolver extends PageDataResolver
{
    public function __construct(
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPages $pages,
    ) {}

    protected function resolveValue(): RequestLogPageData|null
    {
        $filter = $this->filters->toData();

        if ($filter->beforeId === null) {
            return null;
        }

        $this->reading->mark();

        return ($this->pages)($filter);
    }
}
