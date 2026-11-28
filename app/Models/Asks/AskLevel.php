<?php

declare(strict_types=1);

namespace App\Models\Asks;

use App\Asks\Enums\CoreAskType;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use App\Events\Asks\AskLevelAnswered;
use App\Events\Asks\AskLevelAssigned;
use App\Events\Asks\AskLevelAttentionRecorded;
use App\Events\Asks\AskLevelWakeRecorded;
use App\Models\Support\Accessor;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $ask_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $type_key
 * @property int $version
 * @property int $route_version
 * @property CarbonImmutable $accepted_at
 * @property string|null $result
 * @property string|null $wake
 * @property string|null $attention
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $holder_key
 *
 * @mixin \Eloquent
 */
final class AskLevel extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;
    use OrdersById;
    use RaisesEvents;

    public const string PENDING_DELIVERY = 'pending';

    /**
     * Orders question and stuck asks before review and merge asks.
     */
    private const string URGENT_FIRST = 'case when ask_levels.type_key in (?, ?) then 0 else 1 end';

    protected function casts(): array
    {
        return [
            'accepted_at' => 'immutable_datetime',
            'version' => 'integer',
            'route_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The ask's new level to its holder, at the ask's version and the routing configuration's version, kept apart.
     */
    public static function create(Ask $ask, ActorReference $holder, int $routeVersion): self
    {
        $level = new self();
        $level->ask_id = $ask->id;
        $level->actor_type = $holder->type;
        $level->actor_id = $holder->id;
        $level->type_key = $ask->type_key->key;
        $level->version = $ask->version;
        $level->route_version = $routeVersion;
        $level->accepted_at = CarbonImmutable::now();

        $level->saveAndAssert();
        $level->raise(new AskLevelAssigned($ask->id, $level->id, $level->type_key, $holder));

        return $level;
    }

    // ----------[ Mutations ]----------

    /**
     * The level's target answered, with the body and how much attention it asks.
     */
    public function answer(string $body, string $attention): void
    {
        $this->result = $body;
        $this->attention = $attention;
        $this->save();
        $this->raise(new AskLevelAnswered($this->ask_id, $this->id));
    }

    /**
     * The level keeps how its target was woken.
     */
    public function recordWake(string $wake): void
    {
        $this->wake = $wake;
        $this->save();
        $this->raise(new AskLevelWakeRecorded($this->ask_id, $this->id, $wake));
    }

    /**
     * The level keeps how much attention its answer asks.
     */
    public function recordAttention(string $attention): void
    {
        $this->attention = $attention;
        $this->save();
        $this->raise(new AskLevelAttentionRecorded($this->ask_id, $this->id, $attention));
    }

    // ----------[ Predicates ]----------

    public function isHeldByAgent(): bool
    {
        return $this->actor()->isAgent();
    }

    // ----------[ Transformers ]----------

    public function lockDelivery(): self
    {
        return self::findLockedById($this->id);
    }

    // ----------[ Accessors ]----------

    /**
     * The holder as one text, to group the levels of one holder's queue.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function holderKey(): Attribute
    {
        return Accessor::get(fn () => "{$this->actor_type}:{$this->actor_id}");
    }

    // ----------[ Queries ]----------

    /**
     * The holder of the ask's level before this one, when the ask had one.
     *
     * @return Option<ActorReference>
     */
    public static function resolveHolderBefore(string $askId, string $levelId): Option
    {
        return self::query()
            ->ofAsks([$askId])
            ->whereKeyNot($levelId)
            ->newestVersionFirst()
            ->newestFirst()
            ->firstOption()
            ->map(fn (self $level) => $level->actor());
    }

    /**
     * The holder of the ask's newest level, the final holder once the ask closed, when the ask was ever assigned.
     *
     * @return Option<ActorReference>
     */
    public static function resolveLatestHolderOf(string $askId): Option
    {
        return self::query()
            ->ofAsks([$askId])
            ->newestVersionFirst()
            ->newestFirst()
            ->firstOption()
            ->map(fn (self $level) => $level->actor());
    }

    public static function findCurrentFor(Ask $ask): self
    {
        return self::query()->ofAsks([$ask->id])->atVersion($ask->version)->firstOrFail();
    }

    /**
     * @param  list<string>  $asks
     * @return array<string, string>
     */
    public static function resolveRepliesTo(array $asks): array
    {
        return self::query()->ofAsks($asks)->answered()->pluck('result', 'ask_id')->all();
    }

    /**
     * The version of each of the levels that is still current, keyed by level id; a level that is no longer current is left
     * out.
     *
     * @param  list<string>  $levels
     * @return array<string, int>
     */
    public static function resolveActiveVersions(array $levels): array
    {
        if ($levels === []) {
            return [];
        }

        return self::query()->currentLevels()->whereKey($levels)
            ->pluck('ask_levels.version', 'ask_levels.id')->map(fn (mixed $version) => (int) $version)->all();
    }

    public static function findNextFor(ActorReference $holder): self|null
    {
        return self::query()->currentLevels()
            ->byActor($holder)
            ->urgentFirst()
            ->acceptedFirst()
            ->first();
    }

    /**
     * The unanswered current levels of open asks, oldest first, for the ask clock.
     *
     * @return list<self>
     */
    public static function findUnansweredCurrent(int $limit): array
    {
        $levels = self::query()->currentLevels()
            ->unanswered()
            ->acceptedFirst()
            ->limit($limit)
            ->get();

        return array_values($levels->all());
    }

    /**
     * When each holder last answered a level, by holder key, so its queued asks wait from that moment.
     *
     * @return array<string, CarbonImmutable>
     */
    public static function resolveLastAnswerTimes(): array
    {
        $answered = self::query()
            ->answered()
            ->lastAnswerPerHolder()
            ->get();

        $times = [];

        foreach ($answered as $row) {
            $times[$row->holderKey] = CarbonImmutable::parse((string) $row->getAttribute('answered_at'));
        }

        return $times;
    }

    /**
     * Whether the actor already held a level of the ask, which makes an escalation to it a cycle.
     */
    public static function hasHeld(Ask $ask, ActorReference $actor): bool
    {
        return self::query()->ofAsks([$ask->id])->byActor($actor)->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function currentLevels(Builder $query): void
    {
        $query->join('asks', 'asks.id', '=', 'ask_levels.ask_id')
            ->join('assignments', function ($assignment): void {
                $assignment->on('assignments.record_id', '=', 'ask_levels.ask_id')
                    ->where('assignments.record_type', Ask::linkType())
                    ->whereColumn('assignments.holder_type', 'ask_levels.actor_type')
                    ->whereColumn('assignments.holder_id', 'ask_levels.actor_id');
            })
            ->where('asks.open', true)->whereColumn('asks.version', 'ask_levels.version')
            ->select('ask_levels.*');
    }

    /**
     * The levels of the asks.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofAsks(Builder $query, array $ids): void
    {
        $query->whereIn('ask_levels.ask_id', $ids);
    }

    /**
     * The level of that version of its ask.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atVersion(Builder $query, int $version): void
    {
        $query->where('ask_levels.version', $version);
    }

    /**
     * The levels that hold an answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function answered(Builder $query): void
    {
        $query->whereNotNull('ask_levels.result');
    }

    /**
     * The levels that hold no answer yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unanswered(Builder $query): void
    {
        $query->whereNull('ask_levels.result');
    }

    /**
     * The levels newest version first, before any order set earlier.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestVersionFirst(Builder $query): void
    {
        $query->reorder('ask_levels.version', 'desc');
    }

    /**
     * The levels of an urgent ask type first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function urgentFirst(Builder $query): void
    {
        $query->orderByRaw(self::URGENT_FIRST, CoreAskType::urgentKeys());
    }

    /**
     * The levels accepted longest ago first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acceptedFirst(Builder $query): void
    {
        $query->orderBy('ask_levels.accepted_at')->orderBy('ask_levels.id');
    }

    /**
     * One row for each holder with the moment of its last answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastAnswerPerHolder(Builder $query): void
    {
        $query->groupBy('actor_type', 'actor_id')->selectRaw('actor_type, actor_id, max(updated_at) as answered_at');
    }

    /**
     * Only the ask of each row, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function askIds(Builder $query): void
    {
        $query->select('ask_id');
    }

    /**
     * The levels whose attention still waits on delivery, and the current level of every ask.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingDeliveryOrCurrent(Builder $query): void
    {
        $query->where(fn (Builder $waiting) => $waiting
            ->where('attention', self::PENDING_DELIVERY)
            ->orWhereIn('id', self::query()->currentLevels()->keys()));
    }
}
