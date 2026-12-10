<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Enums\ActivityLevel;
use App\Agents\Enums\ActivityType;
use App\Agents\Policies\ActivityPolicy;
use App\Agents\Resources\ActivityEntryResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Contracts\Prunable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $project_id
 * @property ActivityLevel $level
 * @property ActivityType $type
 * @property string $subject
 * @property list<string>|null $found
 * @property CarbonImmutable $occurred_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[Table('activity_entries')]
#[UsePolicy(ActivityPolicy::class)]
final class ActivityEntry extends JournalModel implements ProjectOwned, Prunable, RootModel
{
    use HasActorColumns;
    use Linkable;
    use MassPrunable;
    use ProjectMembership;

    /**
     * The most entries one read returns.
     */
    public const int READ_ENTRY_LIMIT = 100;

    /**
     * The most entries kept for one project, or for the entries of no project; older ones are pruned.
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
        ProjectOwner $owner,
        array $found = [],
    ): self {
        $entry = new self();
        $entry->setActivity($actor, $type, $subject, $owner, $found);
        $entry->save();

        return $entry;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ActivityEntryResource
    {
        return ActivityEntryResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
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

    /**
     * @param  list<string>  $found
     */
    private function setActivity(
        ActorReference $actor,
        ActivityType $type,
        string $subject,
        ProjectOwner $owner,
        array $found,
    ): void {
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->assignOwner($owner);
        $this->level = $type->defaultLevel();
        $this->type = $type;
        $this->subject = mb_substr($subject, 0, self::SUBJECT_CHARACTER_LIMIT);

        $this->found = self::foundSummary($found);

        $this->occurred_at = CarbonImmutable::now();
    }

    // ----------[ Scopes ]----------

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
     * The entries of each project, and of no project, older than the newest ones each keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastKeptLimit(Builder $query): void
    {
        $ranked = self::query()->select('id')->selectPositionInGroup('place', 'project_id', [
            'occurred_at' => 'desc',
            'id' => 'desc',
        ]);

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
        if (! self::hasActivityEntries($found)) {
            return null;
        }

        return self::shortenedFound($found);
    }

    /**
     * @param  array<array-key, mixed>  $found
     *
     * @phpstan-assert-if-true !array{} $found
     */
    private static function hasActivityEntries(array $found): bool
    {
        return $found !== [];
    }

    /**
     * Each environment's entries past its kept limit, the oldest first.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->pastKeptLimit();
    }
}
