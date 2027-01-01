<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Models;

use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Events\SystemLogEntryRecorded;
use App\Engine\SystemLog\Events\SystemLogFailureRecorded;
use App\Engine\SystemLog\Resources\SystemLogEntryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something the journal logged, with how often and when it was logged.
 *
 * @property string $id
 * @property LogSeverity $severity
 * @property string $message
 * @property ClearableOption<string> $source
 * @property ClearableOption<string> $data
 * @property ClearableOption<LoggedExceptionData> $exception
 * @property string $fingerprint
 * @property int $times_logged
 * @property Carbon $last_logged_at
 * @property Carbon $created_at
 * @property list<string> $logged_times
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withFingerprint(string $fingerprint)
 * @method static \App\Engine\Domains\ModelQuery<static> withSeverity(\App\Engine\SystemLog\Enums\LogSeverity $severity)
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('system_log_entries')]
final class SystemLogEntry extends RootModel implements Prunable
{
    use MatchesWords;

    /**
     * The key of the setting that holds how many log entries are kept.
     */
    public const string KEPT = 'engine.system_log_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * The most times of one entry that are kept, the newest.
     */
    public const int KEPT_TIME_LIMIT = 100;

    /**
     * The column a search looks in.
     */
    protected const string WORDS_COLUMN = 'message';

    /**
     * An entry has no time of its last change: it has the time it was last logged.
     */
    public const null UPDATED_AT = null;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'times_logged' => 0,
        'logged_times' => '[]',
    ];

    /**
     * {@inheritDoc}
     *
     * @column logged_times list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'severity' => LogSeverity::class,
            'source' => ClearableOption::class,
            'data' => ClearableOption::class,
            'exception' => ClearableOption::asCast(LoggedExceptionData::class),
            'times_logged' => 'integer',
            'logged_times' => 'array',
            'last_logged_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes down what was logged; the same entry logged again counts up and keeps its newest data.
     */
    public static function createOrRepeat(RecordSystemLogEntryData $data): self
    {
        $entry = self::query()->withFingerprint($data->fingerprint())->firstOrNew();

        $entry->fillFromData($data);

        $entry->fingerprint = $data->fingerprint();
        $entry->times_logged++;
        $entry->last_logged_at = now();

        $times = [$entry->last_logged_at->toIso8601String(), ...$entry->logged_times];

        $entry->logged_times = array_slice($times, 0, self::KEPT_TIME_LIMIT);

        $entry->save();

        $entry->raise(new SystemLogEntryRecorded($entry->id));

        if ($data->isFailure()) {
            $entry->raise(new SystemLogFailureRecorded($entry->id));
        }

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
    public function asResource(): SystemLogEntryResource
    {
        return SystemLogEntryResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The entries, the one logged last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('last_logged_at')->orderByDesc('id');
    }

    /**
     * The entry with the fingerprint, which the same message from the same source has again.
     *
     * @param  Builder<self>  $query
     * @param  string  $fingerprint
     */
    #[Scope]
    protected function withFingerprint(Builder $query, string $fingerprint): void
    {
        $query->where('fingerprint', $fingerprint);
    }

    /**
     * The entries of one severity.
     *
     * @param  Builder<self>  $query
     * @param  LogSeverity  $severity
     */
    #[Scope]
    protected function withSeverity(Builder $query, LogSeverity $severity): void
    {
        $query->where('severity', $severity);
    }
}
