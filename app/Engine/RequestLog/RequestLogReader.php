<?php

declare(strict_types=1);

namespace App\Engine\RequestLog;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;

/**
 * Reads the requests the journal served.
 */
final class RequestLogReader
{
    /**
     * The newest entries, the newest first.
     *
     * @param  int  $limit
     * @return list<RequestLogEntryResource>
     */
    public function newest(int $limit): array
    {
        $entries = RequestLogEntry::query()->newestFirst()->limit($limit)->get();

        return $entries->map(self::resourceOf(...))->values()->all();
    }

    /**
     * The entry as the page shows it.
     */
    private static function resourceOf(RequestLogEntry $entry): RequestLogEntryResource
    {
        return $entry->asResource();
    }
}
