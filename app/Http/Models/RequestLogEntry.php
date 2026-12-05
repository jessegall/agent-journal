<?php

declare(strict_types=1);

namespace App\Http\Models;

use App\Http\Requests\Log\Data\RequestHeaderData;
use App\Http\Requests\Log\Dtos\RecordedRequest;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Http\Resources\RequestLogEntryResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\DataCollection;

/**
 * One request the journal served, kept in the rolling request log with its secrets masked.
 *
 * @property string $id
 * @property string $method
 * @property string $path
 * @property string|null $route_name
 * @property int $status
 * @property int $duration_ms
 * @property int $queries_run
 * @property int $models_loaded
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property DataCollection<int, RequestHeaderData> $request_headers
 * @property string|null $request_body
 * @property bool $is_request_body_cut
 * @property string|null $response_content_type
 * @property string|null $response_body
 * @property bool $is_response_body_cut
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class RequestLogEntry extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const null UPDATED_AT = null;

    protected $table = 'request_logs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'duration_ms' => 'integer',
            'queries_run' => 'integer',
            'models_loaded' => 'integer',
            'request_headers' => DataCollection::class.':'.RequestHeaderData::class,
            'is_request_body_cut' => 'boolean',
            'is_response_body_cut' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the served request in the log.
     */
    public static function create(RecordedRequest $request): self
    {
        $entry = new self();
        $entry->setRecordedRequest($request);
        $entry->saveAndAssert();

        return $entry;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RequestLogEntryResource
    {
        return RequestLogEntryResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setRecordedRequest(RecordedRequest $request): void
    {
        $this->method = $request->method;
        $this->path = $request->path;
        $this->route_name = $request->routeName;
        $this->status = $request->status;
        $this->duration_ms = $request->durationMs;
        $this->queries_run = $request->reads->queriesRun;
        $this->models_loaded = $request->reads->modelsLoaded;
        $this->actor_type = $request->actor?->type;
        $this->actor_id = $request->actor?->id;
        $this->request_headers = RequestHeaderData::collect($request->requestHeaders, DataCollection::class);
        $this->request_body = $request->requestBody?->text;
        $this->is_request_body_cut = $request->requestBody !== null && $request->requestBody->isCut;
        $this->response_content_type = $request->responseContentType;
        $this->response_body = $request->responseBody?->text;
        $this->is_response_body_cut = $request->responseBody !== null && $request->responseBody->isCut;
    }

    // ----------[ Queries ]----------

    /**
     * A page of the requests the filter keeps, newest first, older than the request of this id when one is given.
     *
     * @return list<self>
     */
    public static function findPage(RequestLogFilter $filter, string|null $beforeId, int $limit): array
    {
        $entries = self::query()->tap($filter->filter(...))->olderThan($beforeId)->newestFirst()->limit($limit)->get();

        return array_values($entries->all());
    }

    public static function findWithId(string $id): self
    {
        return self::query()->whereKey($id)->firstOrFail();
    }

    public static function countMatching(RequestLogFilter $filter): int
    {
        return self::query()->tap($filter->filter(...))->count();
    }

    public static function countAll(): int
    {
        return self::query()->count();
    }

    // ----------[ Scopes ]----------

    /**
     * The requests the filter keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, RequestLogFilter $filter): void
    {
        $query
            ->when($filter->statusClass !== null, fn (Builder $q) => $q->whereBetween('status', [
                $filter->statusClass * 100,
                $filter->statusClass * 100 + 99,
            ]))
            ->when($filter->method !== null, fn (Builder $q) => $q->where('method', $filter->method))
            ->when($filter->search !== null, fn (Builder $q) => $q->matchingSearch($filter))
            ->when($filter->actorType !== null, fn (Builder $q) => $q->where('actor_type', $filter->actorType))
            ->when($filter->isSlowOnly, fn (Builder $q) => $q->where('duration_ms', '>', RequestLogFilter::SLOW_MS));
    }

    /**
     * The requests older than the request of this id; every request when none is given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string|null $id): void
    {
        $query->when($id !== null, fn (Builder $q) => $q->where('id', '<', $id));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * The entries older than the newest ones the log keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastNewest(Builder $query, int $limit): void
    {
        $query->whereNotIn('id', self::query()->select('id')->orderByDesc('id')->limit($limit));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matchingSearch(Builder $query, RequestLogFilter $filter): void
    {
        $query->where(fn (Builder $either) => $either
            ->whereLike('path', '%'.$filter->search.'%', caseSensitive: false)
            ->orWhereLike('route_name', '%'.$filter->search.'%', caseSensitive: false));
    }
}
