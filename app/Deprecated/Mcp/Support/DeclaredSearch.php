<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Actors\ActorReference;
use App\Agents\AgentContext;
use App\Deprecated\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Search\Contracts\RecordSearch;
use App\Deprecated\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Deprecated\Search\Data\EmittedHit;
use App\Deprecated\Search\Dtos\DeclaredSearchable;
use App\Deprecated\Search\Dtos\ScopeResolution;
use App\Deprecated\Search\Dtos\SearchOutput;
use App\Deprecated\Search\Dtos\SearchOwner;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Dtos\SearchRequest;
use App\Deprecated\Search\Enums\SearchSurface;
use App\Deprecated\Search\SearchOwnerService;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Support\McpReadContinuation;

/**
 * The search tool over the sources the domains declare: words with an optional scope and limit, a continuation, or
 * a discovery page of the sources the caller may search. The answer names its status and the one next action.
 *
 * @deprecated
 */
final readonly class DeclaredSearch
{
    public const string TOOL = 'search';

    private const string DISCOVERY_SELECTOR = 'discover';

    public function __construct(
        private RecordSearch $main,
        private SearchSourceCatalogueContract $eligibility,
        private ContinuationCodecContract $continuations,
        private AgentContext $agent,
        private SearchOwnerService $owners,
    ) {}

    public function search(ToolArgumentSet $arguments): ToolResult
    {
        $continuation = $arguments->optionalString('continuation');

        if ($this->hasSignedContinuation($continuation)) {
            return $this->signedCursor($continuation);
        }

        $request = $this->requestFrom($arguments, $continuation);

        if ($request->isDiscovery()) {
            return $this->discover($request->discoveryPrefix(), $request->limit);
        }

        return $this->reply($this->main->search($this->owner(), $this->reader(), $request));
    }

    /**
     * A signed two-part cursor: the next discovery page; a cursor not issued to this caller is refused.
     */
    private function signedCursor(string $cursor): ToolResult
    {
        $read = $this->continuations->open($cursor, self::TOOL, self::DISCOVERY_SELECTOR);

        return $this->discover(
            (string) $read->filters['prefix'],
            (int) $read->filters['limit'],
            (string) $read->filters['after'],
        );
    }

    private function discover(string $prefix, int $limit, string|null $after = null): ToolResult
    {
        $page = $this->eligibility->discover($this->reader(), $prefix, $limit, $after);
        $next = [];

        if ($page->hasMore()) {
            $next[] = new NextAction(self::TOOL, ['continuation' => $this->continuations->issue(
                new McpReadContinuation(self::TOOL, self::DISCOVERY_SELECTOR, [
                    'prefix' => $prefix,
                    'limit' => $limit,
                    'after' => $page->nextAfter,
                ], 1),
            )]);
        }

        return ToolResult::succeeded([
            'search_status' => $page->hasMore() ? 'more' : 'complete',
            'prefix' => $prefix,
            'sources' => array_map(fn (DeclaredSearchable $source) => self::sourceOf($source), $page->sources),
        ], $next);
    }

    private function reply(SearchOutput $reply): ToolResult
    {
        $fields = [
            'search_status' => $reply->status->value,
            'hits' => array_map(fn (EmittedHit $hit) => $hit->toArray(), $reply->hits),
        ];

        $next = [];

        if ($reply->directOpen !== null) {
            $fields['direct_open'] = $reply->directOpen->toArray();
            $open = $reply->directOpen->open;
            $next[] = new NextAction($open->tool, $open->arguments);
        }

        if ($reply->reason !== null) {
            $fields['reason'] = $reply->reason;
        }

        if ($this->hasFailedSources($reply)) {
            $fields['failed_sources'] = $reply->failedSources;
        }

        if ($this->hasSourceChoices($reply)) {
            $fields['source_choices'] = $reply->sourceChoices;
        }

        if ($this->hasResolvedScope($reply)) {
            $fields['alternatives'] = array_map(
                fn (DeclaredSearchable $source) => self::sourceOf($source),
                $reply->scope->sources,
            );

            $next[] = new NextAction(self::TOOL, ScopeResolution::DISCOVERY_ACTION);
        }

        if ($reply->continuation !== null) {
            $next[] = new NextAction(self::TOOL, ['continuation' => $reply->continuation]);
        }

        foreach ($reply->narrowerSearches() as $arguments) {
            $next[] = new NextAction(self::TOOL, $arguments);
        }

        return ToolResult::succeeded($fields, $next);
    }

    /**
     * @return array{key: string, label: string, display: string}
     */
    private static function sourceOf(DeclaredSearchable $source): array
    {
        return [
            'key' => $source->qualifiedKey,
            'label' => $source->label(),
            'display' => $source->display(),
        ];
    }

    private function owner(): SearchOwner
    {
        $actor = ActorReference::forAgent($this->agent->agentId);

        return $this->owners->of(
            $this->agent->sessionId,
            $actor,
            self::TOOL,
            SearchSurface::AgentTool,
        );
    }

    private function reader(): SearchReader
    {
        return new SearchReader(ActorReference::forAgent($this->agent->agentId), SearchSurface::AgentTool);
    }

    /**
     * A signed continuation has two parts; a search handle has three.
     */
    private static function isSignedCursor(string $continuation): bool
    {
        return substr_count($continuation, '.') === 1;
    }

    private function requestFrom(ToolArgumentSet $arguments, string|null $continuation = null): SearchRequest
    {
        $query = $arguments->optionalString('query');
        $within = $arguments->optionalString('within');
        $limit = $arguments->optionalPositiveInteger('limit');
        $shouldDiscover = $arguments->flag('discover');
        $prefix = $arguments->optionalString('prefix');

        return SearchRequest::parse(
            query: $query,
            within: $within,
            limit: $limit,
            continuation: $continuation,
            shouldDiscover: $shouldDiscover,
            prefix: $prefix,
        );
    }

    private function hasFailedSources(SearchOutput $reply): bool
    {
        return $reply->failedSources !== [];
    }

    private function hasSourceChoices(SearchOutput $reply): bool
    {
        return $reply->sourceChoices !== [];
    }

    /** @phpstan-assert-if-true !=null $continuation */
    private function hasSignedContinuation(string|null $continuation = null): bool
    {
        return $continuation !== null && self::isSignedCursor($continuation);
    }

    private function hasResolvedScope(SearchOutput $reply): bool
    {
        return $reply->scope instanceof ScopeResolution;
    }
}
