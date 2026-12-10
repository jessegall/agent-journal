<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Models;

use App\Deprecated\Http\Requests\Log\Data\RequestHeaderData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;
use App\Deprecated\Http\Requests\Log\Dtos\RecordedRequest;
use App\Deprecated\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Deprecated\Http\Requests\Log\Dtos\Support\RequestLogLine;
use App\Deprecated\Http\Resources\RequestLogEntryResource;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\MassPrunable;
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
 * @property-read RequestLogListItemData $list_item
 * @property-read RecordMetadata $record_metadata
 * @property-read RequestLogLine $request_line
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class RequestLogEntry extends JournalModel implements Prunable, RootModel
{
    use Linkable;
    use MassPrunable;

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

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RequestLogEntryResource
    {
        return RequestLogEntryResource::from($this);
    }

    // ----------[ Accessors ]----------

    /** @return Attribute<RequestLogListItemData, never> */
    protected function listItem(): Attribute
    {
        return Accessor::get(fn () => RequestLogListItemData::from($this));
    }

    /** @return Attribute<RequestLogLine, never> */
    protected function requestLine(): Attribute
    {
        return Accessor::get(fn () => new RequestLogLine(
            $this->method,
            $this->path,
            $this->route_name,
            $this->status,
            $this->duration_ms,
        ));
    }

    // ----------[ Internals ]----------

    private function setRecordedRequest(RecordedRequest $request): void
    {
        $this->method = $request->line->method;
        $this->path = $request->line->path;
        $this->route_name = $request->line->routeName;
        $this->status = $request->line->status;
        $this->duration_ms = $request->line->durationMs;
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
    protected function olderThan(Builder $query, string|null $id = null): void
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

    /**
     * The entries past the newest ones the request log keeps.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $limit = (int) config('journal.request_log.limit');

        return self::query()->pastNewest($limit);
    }
}
