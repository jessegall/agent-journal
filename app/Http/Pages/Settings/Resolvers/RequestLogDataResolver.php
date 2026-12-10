<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Models\RequestLogEntry;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Http\Requests\Log\RequestLogReading;
use App\Http\Requests\Log\RequestLogRequest;
use App\Http\Requests\Settings\SettingsRequest;
use App\Resolvers\Http\RequestLogEntryResolver;
use Illuminate\Container\Attributes\Config;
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

    /**
     * The most requests one page holds.
     */
    public const int PAGE_LIMIT = 50;

    public function __construct(
        private readonly SettingsRequest $settings,
        private readonly RequestLogRequest $filters,
        private readonly RequestLogReading $reading,
        #[Config('journal.request_log.limit')]
        private readonly int $limit,
    ) {}

    protected function resolveValue(): RequestLogPageData|null
    {
        if ($this->settings->section() !== self::SECTION) {
            return null;
        }

        $this->reading->mark();
        $filter = $this->filters->toData();

        return $this->page(RequestLogFilter::of($filter));
    }

    /**
     * The page of requests older than the one the input names, under its filters.
     */
    public function olderPage(RequestLogPageInput $input): RequestLogPageData
    {
        return $this->page(RequestLogFilter::of($input), $input->beforeId);
    }

    private function page(RequestLogFilter $filter, string|null $beforeId = null): RequestLogPageData
    {
        $read = RequestLogEntry::query()->tap($filter->filter(...))->olderThan($beforeId)->newestFirst();
        $entries = $read->limit(self::PAGE_LIMIT + 1)->get()->values();
        $page = [...$entries->take(self::PAGE_LIMIT)->values()];
        $hasOlder = count($entries) > self::PAGE_LIMIT && $page !== [];

        return RequestLogPageData::from([
            'items' => $page,
            'total' => RequestLogEntryResolver::countAll()->resolve(),
            'matching' => RequestLogEntryResolver::countMatching($filter)->resolve(),
            'limit' => $this->limit,
            'slowMs' => RequestLogFilter::SLOW_MS,
            'nextBeforeId' => self::nextBeforeId($hasOlder, $page),
        ]);
    }

    /**
     * @param  list<RequestLogEntry>  $page
     */
    private static function nextBeforeId(bool $hasOlder, array $page): string|null
    {
        if (! $hasOlder) {
            return null;
        }

        return $page[count($page) - 1]->id;
    }
}
