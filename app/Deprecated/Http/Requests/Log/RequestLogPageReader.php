<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log;

use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Requests\Log\Data\OlderRequestsData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use App\Deprecated\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Deprecated\Resolvers\Http\RequestLogEntryResolver;
use Illuminate\Container\Attributes\Config;

/**
 * One page of the request log under the filters an input names: the newest page with the log's counts, or the page
 * older than its cursor, read in one bounded query.
 *
 * @deprecated
 */
final readonly class RequestLogPageReader
{
    /**
     * The most requests one page holds.
     */
    public const int PAGE_LIMIT = 50;

    public function __construct(#[Config('journal.request_log.limit')] private int $limit) {}

    public function newest(RequestLogPageInput $input): RequestLogPageData
    {
        $filter = RequestLogFilter::of($input);
        $page = $this->slice($filter);

        return RequestLogPageData::from([
            'items' => $page->items,
            'total' => RequestLogEntryResolver::countAll()->resolve(),
            'matching' => RequestLogEntryResolver::countMatching($filter)->resolve(),
            'limit' => $this->limit,
            'slowMs' => RequestLogFilter::SLOW_MS,
            'nextBeforeId' => $page->nextBeforeId,
        ]);
    }

    public function older(RequestLogPageInput $input): OlderRequestsData
    {
        return $this->slice(RequestLogFilter::of($input), $input->beforeId);
    }

    private function slice(RequestLogFilter $filter, string|null $beforeId = null): OlderRequestsData
    {
        $read = RequestLogEntry::query()->tap($filter->filter(...))->olderThan($beforeId)->newestFirst();
        $entries = $read->limit(self::PAGE_LIMIT + 1)->get()->values();
        $page = [...$entries->take(self::PAGE_LIMIT)->values()];
        $hasOlder = count($entries) > self::PAGE_LIMIT && $page !== [];

        return OlderRequestsData::from(['items' => $page, 'nextBeforeId' => self::nextBeforeId($hasOlder, $page)]);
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
