<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\OlderRequestsData;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;
use App\Resolvers\Http\RequestLogEntryResolver;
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
    ) {}

    /**
     * Older requests start only from the cursor the newest page installed; without one nothing is read.
     */
    protected function resolveValue(): OlderRequestsData|null
    {
        if ($this->settings->section() !== RequestLogDataResolver::SECTION) {
            return null;
        }

        $filter = $this->filters->toData();

        if ($filter->beforeId === null) {
            return OlderRequestsData::from(['items' => []]);
        }

        $this->reading->mark();
        $limit = RequestLogDataResolver::PAGE_LIMIT;
        $entries = RequestLogEntryResolver::page(RequestLogFilter::of($filter), $filter->beforeId, $limit + 1)
            ->many()
            ->resolve()
            ->values();
        $items = $entries->take($limit)->values();

        return OlderRequestsData::from([
            'items' => $items->all(),
            'nextBeforeId' => $entries->count() > $limit ? $items->last()->id : null,
        ]);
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
