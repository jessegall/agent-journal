<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Enums\ActivityLevel;
use App\Agents\Enums\ActivityType;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\HasActorColumns;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $environment_id
 * @property string|null $project_id
 * @property ActivityLevel $level
 * @property ActivityType $type
 * @property string $subject
 * @property list<string>|null $found
 * @property CarbonImmutable $occurred_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('activity_entries')]
final class ActivityEntry extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;
    use ProjectMembership;

    /**
     * The most entries one read returns.
     */
    public const int READ_ENTRY_LIMIT = 100;

    /**
     * The most entries kept for one environment; older ones are pruned.
     */
    public const int KEPT_ENTRY_LIMIT = 2000;

    /**
     * The longest a subject may be: a command or a posted line is cut to this many characters.
     */
    public const int SUBJECT_CHARACTER_LIMIT = 200;

    /**
     * The most found items one entry keeps.
     */
    public const int FOUND_COUNT_LIMIT = 5;

    /**
     * The longest one found item may be.
     */
    public const int FOUND_CHARACTER_LIMIT = 120;

    /**
     * @return array<string, string>
     *
     * @column found list<string>|null
     */
    protected function casts(): array
    {
        return [
            'level' => ActivityLevel::class,
            'type' => ActivityType::class,
            'found' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * What an agent just did, at its type's level, its subject and what it found cut to their limits.
     *
     * @param  list<string>  $found
     */
    public static function create(
        ActorReference $actor,
        ActivityType $type,
        string $subject,
        string|null $environmentId,
        ProjectOwner $owner,
        array $found = [],
    ): self {
        $entry = new self();
        $entry->actor_type = $actor->type;
        $entry->actor_id = $actor->id;
        $entry->environment_id = $environmentId;
        $entry->assignOwner($owner);
        $entry->level = $type->defaultLevel();
        $entry->type = $type;
        $entry->subject = mb_substr($subject, 0, self::SUBJECT_CHARACTER_LIMIT);

        $entry->found = self::foundSummary($found);

        $entry->occurred_at = CarbonImmutable::now();
        $entry->save();

        return $entry;
    }

    // ----------[ Internals ]----------

    /**
     * @param  list<string>  $found
     * @return list<string>
     */
    private static function shortenedFound(array $found): array
    {
        $kept = array_slice($found, 0, self::FOUND_COUNT_LIMIT);

        return array_map(fn (string $each) => mb_substr($each, 0, self::FOUND_CHARACTER_LIMIT), $kept);
    }

    // ----------[ Scopes ]----------

    /**
     * An environment's entries older than the entry a reader saw last, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestBefore(Builder $query, string|null $environmentId, self|null $cursor): void
    {
        $query
            ->where('environment_id', $environmentId)
            ->when($cursor !== null, fn (Builder $older) => $older->olderThanCursor($cursor))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }

    /**
     * An environment's entries made after the one with this id, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function after(Builder $query, string|null $environmentId, string $entryId): void
    {
        $query->where('environment_id', $environmentId)->where('id', '>', $entryId)->orderBy('id');
    }

    /**
     * The rows of any of the given ids.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function withAnyId(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('id', $ids);
    }

    /**
     * The entries of each environment older than the newest ones it keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastKeptLimit(Builder $query): void
    {
        $ranked = self::query()->selectRaw(
            'id, row_number() over (partition by environment_id order by occurred_at desc, id desc) as place',
        );

        $query->whereIn('id', fn ($pruned) => $pruned->fromSub($ranked, 'ranked')
            ->where('place', '>', self::KEPT_ENTRY_LIMIT)
            ->select('id'));
    }

    /**
     * @param  list<string>  $found
     * @return list<string>|null
     */
    private static function foundSummary(array $found): array|null
    {
        if ($found === []) {
            return null;
        }

        return self::shortenedFound($found);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function beforeCursor(Builder $query, ActivityEntry|null $cursor): void
    {
        $query
            ->where('occurred_at', '<', $cursor->occurred_at)
            ->orWhere(fn (Builder $same) => $same
                ->where('occurred_at', $cursor->occurred_at)
                ->where('id', '<', $cursor->id));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThanCursor(Builder $query, ActivityEntry|null $cursor): void
    {
        $query->where(fn (Builder $before) => $before->beforeCursor($cursor));
    }
}
