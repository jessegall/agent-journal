<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Enums\ServedRequestType;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A request the journal served: its method, path, status and duration, what it sent and what it was answered.
 *
 * @property string $id
 * @property string $method
 * @property string $path
 * @property int $status
 * @property int $duration_ms
 * @property Carbon $created_at
 * @property ClearableOption<string> $request_headers
 * @property ClearableOption<string> $request_body
 * @property ClearableOption<string> $response_headers
 * @property ClearableOption<string> $response_body
 * @property ClearableOption<string> $actor_id
 * @property ServedRequestType $type
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofType(\App\Engine\RequestLog\Enums\ServedRequestType $type)
 * @method static \App\Engine\Domains\ModelQuery<static> onlyListedColumns()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> servedSince(\Carbon\CarbonImmutable $time)
 * @method static \App\Engine\Domains\ModelQuery<static> toPathsUnder(string $start)
 * @method static \App\Engine\Domains\ModelQuery<static> withTimesOnly()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('request_log_entries')]
final class RequestLogEntry extends RootModel implements Prunable
{
    use BelongsToOneActor;

    /**
     * The key of the setting that holds how many requests are kept.
     */
    public const string KEPT = 'engine.request_log_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 500;

    public const null UPDATED_AT = null;

    /**
     * What kind of request it was is internal to the log.
     *
     * @var list<string>
     */
    protected $hidden = ['type'];

    /**
     * @column request_headers \App\Engine\Options\ClearableOption<string>
     * @column request_body \App\Engine\Options\ClearableOption<string>
     * @column response_headers \App\Engine\Options\ClearableOption<string>
     * @column response_body \App\Engine\Options\ClearableOption<string>
     * @column actor_id \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'duration_ms' => 'integer',
            'type' => ServedRequestType::class,
            'request_headers' => ClearableOption::class,
            'request_body' => ClearableOption::class,
            'response_headers' => ClearableOption::class,
            'response_body' => ClearableOption::class,
            'actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the entry of a served request.
     *
     * @param  RecordServedRequestData  $data
     * @param  Option<Actor>  $actor
     * @return self
     */
    public static function create(RecordServedRequestData $data, Option $actor = new None()): self
    {
        $entry = new self();

        $entry->fillFromData($data);

        foreach ($actor as $found) {
            $entry->setActor($found);
        }

        $entry->save();

        return $entry;
    }

    // ----------[ Getters ]----------

    /**
     * Every entry.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->newestFirst();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RequestLogEntryResource
    {
        return RequestLogEntryResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The entries without what was sent and answered, for a list that shows neither.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onlyListedColumns(Builder $query): void
    {
        $query->select(['id', 'method', 'path', 'status', 'duration_ms', 'created_at', 'actor_id']);
    }

    /**
     * The entries, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Limits the query to what was served at or after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function servedSince(Builder $query, CarbonImmutable $time): void
    {
        $query->where('created_at', '>=', $time);
    }

    /**
     * Limits the query to the requests of the type.
     *
     * @param  Builder<self>  $query
     * @param  ServedRequestType  $type
     */
    #[Scope]
    protected function ofType(Builder $query, ServedRequestType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * Limits the query to the requests whose path starts with the text.
     *
     * @param  Builder<self>  $query
     * @param  string  $start
     */
    #[Scope]
    protected function toPathsUnder(Builder $query, string $start): void
    {
        $query->where('path', 'like', "{$start}%");
    }

    /**
     * The entries with only their path and how long they took.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTimesOnly(Builder $query): void
    {
        $query->select(['id', 'path', 'duration_ms']);
    }
}
