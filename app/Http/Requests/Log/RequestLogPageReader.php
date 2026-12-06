<?php

declare(strict_types=1);

namespace App\Http\Requests\Log;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Resolvers\Http\RequestLogEntryResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Config;

/**
 * A page of the request log for the Settings page, newest first, under the filters the page shows.
 */
final readonly class RequestLogPageReader
{
    /**
     * The most requests one page holds.
     */
    public const int PAGE_LIMIT = 50;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RequestLogEntryResolver $entry,

        // ----------[ Dependencies ]----------

        #[Config('journal.request_log.limit')]
        private int $limit,

    ) {}

    public function __invoke(RequestLogPageInput $input): RequestLogPageData
    {
        return $this->page(RequestLogFilter::of($input), $input->beforeId);
    }

    public function newest(RequestLogPageInput $input): RequestLogPageData
    {
        return $this->page(RequestLogFilter::of($input), null);
    }

    private function page(RequestLogFilter $filter, string|null $beforeId): RequestLogPageData
    {
        $entries = array_values($this->entry->page($filter, $beforeId, self::PAGE_LIMIT + 1)->many()->resolve()->all());
        $page = array_slice($entries, 0, self::PAGE_LIMIT);
        $hasOlder = count($entries) > self::PAGE_LIMIT && $page !== [];

        return RequestLogPageData::from([
            'items' => $page,
            'total' => $this->entry->countAll()->resolve(),
            'matching' => $this->entry->countMatching($filter)->resolve(),
            'limit' => $this->limit,
            'slowMs' => RequestLogFilter::SLOW_MS,
            'nextBeforeId' => $this->nextBeforeId($hasOlder, $page),
        ]);
    }

    /**
     * @param  list<RequestLogEntry>  $page
     */
    private function nextBeforeId(bool $hasOlder, array $page): string|null
    {
        if (! $hasOlder) {
            return null;
        }

        return $page[count($page) - 1]->id;
    }
}
