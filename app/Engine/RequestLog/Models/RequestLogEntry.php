<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> beyondNewest(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyListedColumns()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('request_log_entries')]
final class RequestLogEntry extends RootModel
{
    use BelongsToOneActor;

    /**
     * The updated at.
     */
    public const null UPDATED_AT = null;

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

    // ----------[ Mutations ]----------

    /**
     * Deletes every entry but the newest ones, as many as the limit.
     */
    public static function deleteBeyondNewest(int $limit): void
    {
        self::query()->beyondNewest($limit)->delete();
    }

    // ----------[ Getters ]----------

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
     * The entries that are not among the newest ones, as many as the limit.
     *
     * @param  Builder<self>  $query
     * @param  int  $limit
     */
    #[Scope]
    protected function beyondNewest(Builder $query, int $limit): void
    {
        $query->whereNotIn('id', self::query()->newestFirst()->limit($limit)->select('id'));
    }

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
}
