<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * Reads the requests a mock journal recorded, one JSON line each, for a script test.
 */
trait ReadsRecordedRequests
{
    /**
     * The recorded requests in their order, each with its path, authorization and body.
     *
     * @param  string  $report
     * @return Collection<int, array{path: string, authorization: string, body: string}>
     */
    private function requestsIn(string $report): Collection
    {
        $lines = array_filter(explode("\n", File::get($report)));

        /** @var Collection<int, array{path: string, authorization: string, body: string}> */
        return collect(array_values($lines))->map(static fn (string $line): array => json_decode($line, true));
    }

    /**
     * The recorded requests to the path, in their order.
     *
     * @param  string  $report
     * @param  string  $path
     * @return Collection<int, array{path: string, authorization: string, body: string}>
     */
    private function requestsTo(string $report, string $path): Collection
    {
        return $this->requestsIn($report)->where('path', $path)->values();
    }
}
