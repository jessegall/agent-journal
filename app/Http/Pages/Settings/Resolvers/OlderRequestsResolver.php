<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Contracts\ScrollPages;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\OlderRequestsData;
use App\Http\Requests\Log\RequestLogPages;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<OlderRequestsData|null>
 *
 * @implements ScrollPages<OlderRequestsData|null>
 */
#[Scoped]
final class OlderRequestsResolver extends PageDataResolver implements ScrollPages
{
    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        private readonly RequestLogPages $pages,
        private readonly RequestLogResolver $newest,
    ) {}

    protected function resolveValue(): OlderRequestsData|null
    {
        if ($this->settings->section() !== RequestLogResolver::SECTION) {
            return null;
        }

        $filter = $this->filters->toData();

        if ($filter->beforeId === null) {
            return OlderRequestsData::from([
                'items' => [],
                'nextBeforeId' => $this->newest->resolve()?->nextBeforeId,
            ]);
        }

        $this->reading->mark();
        $page = ($this->pages)($filter);

        return OlderRequestsData::from([
            'items' => $page->items,
            'nextBeforeId' => $page->nextBeforeId,
        ]);
    }

    public function itemsField(): string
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
