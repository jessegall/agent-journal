<?php

declare(strict_types=1);

namespace App\Models\Requests;

use App\Models\Support\JournalModel;
use App\Requests\Values\RecordedRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 * @property array<string, list<string|null>|string> $request_headers
 * @property string|null $request_body
 * @property bool $is_request_body_cut
 * @property string|null $response_content_type
 * @property string|null $response_body
 * @property bool $is_response_body_cut
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class RequestLogEntry extends JournalModel
{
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
            'request_headers' => 'array',
            'is_request_body_cut' => 'boolean',
            'is_response_body_cut' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the served request in the log.
     */
    public static function create(RecordedRequest $request): self
    {
        $entry = new self();
        $entry->method = $request->method;
        $entry->path = $request->path;
        $entry->route_name = $request->routeName;
        $entry->status = $request->status;
        $entry->duration_ms = $request->durationMs;
        $entry->queries_run = $request->reads->queriesRun;
        $entry->models_loaded = $request->reads->modelsLoaded;
        $entry->actor_type = $request->actor?->type;
        $entry->actor_id = $request->actor?->id;
        $entry->request_headers = $request->requestHeaders;
        $entry->request_body = $request->requestBody?->text;
        $entry->is_request_body_cut = $request->requestBody !== null && $request->requestBody->isCut;
        $entry->response_content_type = $request->responseContentType;
        $entry->response_body = $request->responseBody?->text;
        $entry->is_response_body_cut = $request->responseBody !== null && $request->responseBody->isCut;
        $entry->saveAndAssert();

        return $entry;
    }

    // ----------[ Scopes ]----------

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
}
