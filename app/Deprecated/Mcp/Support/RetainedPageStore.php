<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Agents\AgentContext;
use App\Deprecated\Mcp\Exceptions\ContinuationStale;
use App\Deprecated\Mcp\Models\RetainedPage;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use Carbon\CarbonImmutable;
use Closure;
use App\Deprecated\Mcp\Support\ContinuationCodec;
use App\Deprecated\Mcp\Support\RetainedEntryReader;

/**
 * Keeps the ordered references of a numbered page the byte budget shortened, and resolves the omitted ones again under
 * the caller's current authorization when its continuation comes back. A retained page is walked to its end before
 * the next numbered page, which is a new live read.
 *
 * @deprecated
 */
final readonly class RetainedPageStore
{
    public function __construct(private AgentContext $agent) {}

    /**
     * @param  list<string>  $references
     */
    public function keep(array $references): string
    {
        $session = AgentSessionResolver::one($this->agent->sessionId)->resolve();
        $expiresAt = CarbonImmutable::now()->addMinutes(ContinuationCodec::LIFETIME_MINUTES);
        $page = $session->createRetainedPage($references, $expiresAt);

        return $page->id;
    }

    /**
     * The entries from the offset on, each read by the reader, which returns only those the caller may still see,
     * keyed by reference.
     *
     * @template T
     *
     * @param  Closure(list<string>): array<string, T>  $read
     * @return RetainedEntryReader<T>
     *
     * @throws ContinuationStale
     */
    public function resolve(string $pageId, int $offset, Closure $read): RetainedEntryReader
    {
        $page = $this->unexpiredPage($pageId);
        $references = array_slice($page->references, $offset);
        $found = $read($references);

        return $this->visibleEntries($references, $found, $offset);
    }

    /**
     * @throws ContinuationStale when the page expired or was never kept
     */
    private function unexpiredPage(string $pageId): RetainedPage
    {
        $session = AgentSessionResolver::one($this->agent->sessionId)->resolve();
        $stale = ContinuationStale::expired();

        return $session->retainedPageOf($pageId)->filterNot($this->isExpired(...))->getOrThrow($stale);
    }

    private function isExpired(RetainedPage $page): bool
    {
        $now = CarbonImmutable::now();

        return $page->isExpiredAt($now);
    }

    /**
     * @template T
     *
     * @param  list<string>  $references
     * @param  array<string, T>  $found
     * @return RetainedEntryReader<T>
     */
    private function visibleEntries(array $references, array $found, int $offset): RetainedEntryReader
    {
        $visibleRecords = [];
        $offsets = [];

        foreach ($references as $index => $reference) {
            if (! $this->hasRetainedReference($reference, $found)) {
                continue;
            }

            $visibleRecords[$reference] = $found[$reference];
            $offsets[$reference] = $offset + $index;
        }

        return new RetainedEntryReader($visibleRecords, $offsets, count($references) - count($visibleRecords));
    }

    /** @param  array<array-key, mixed>  $found */
    private function hasRetainedReference(string $reference, array $found): bool
    {
        return array_key_exists($reference, $found);
    }
}
