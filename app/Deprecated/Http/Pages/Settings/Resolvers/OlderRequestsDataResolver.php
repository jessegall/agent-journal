<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Log\Data\OlderRequestsData;
use App\Deprecated\Http\Requests\Log\RequestLogPageReader;
use App\Deprecated\Http\Requests\Log\RequestLogReading;
use App\Deprecated\Http\Requests\Log\RequestLogRequest;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<OlderRequestsData|null>
 *
 * @implements ScrollPageResolver<OlderRequestsData|null>
 */
#[Scoped]
final class OlderRequestsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPageReader $pages,
    ) {}

    /**
     * Older requests start only from the cursor the newest page installed; without one nothing is read.
     */
    protected function resolveValue(): OlderRequestsData|null
    {
        if (! $this->settings->isRequestLogOpen()) {
            return null;
        }

        $filter = $this->filters->toData();

        if ($filter->beforeId === null) {
            return OlderRequestsData::from(['items' => []]);
        }

        $this->reading->mark();

        return $this->pages->older($filter);
    }

    public static function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        if ($page === null) {
            return new ScrollMetadata('beforeId', currentPage: 1);
        }

        return new ScrollMetadata(
            'beforeId',
            nextPage: $page->nextBeforeId,
            currentPage: $this->filters->toData()->beforeId ?? 1,
        );
    }
}
