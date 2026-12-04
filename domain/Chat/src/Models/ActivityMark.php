<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ActivityMarkKind;
use Domain\Chat\Events\ActivityMarkShown;
use Domain\Chat\Resources\ActivityMarkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Something that happened beside the talk, marked in a chat: a skill an agent read, a memory it kept or weighed. A mark
 * projected from a committed fact keeps the chat, the source it stands for, its version and the snapshot it shows; an
 * older mark keeps its kind and subject.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property ActivityMarkKind|null $kind
 * @property string|null $subject
 * @property string|null $chat_id
 * @property string|null $source_type
 * @property string|null $source_id
 * @property int|null $version
 * @property CarbonImmutable|null $occurred_at
 * @property CarbonImmutable|null $first_visible_at
 * @property MarkSnapshot|null $snapshot
 * @property-read MarkSnapshot $shown
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $line
 *
 * @mixin \Eloquent
 */
final class ActivityMark extends JournalModel implements AuthoredModel, ReadableModel
{
    use BoundedReads;
    use Linkable;

    protected $table = 'chat_activity_marks';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ActivityMarkKind::class,
            'version' => 'integer',
            'occurred_at' => 'immutable_datetime',
            'first_visible_at' => 'immutable_datetime',
            'snapshot' => MarkSnapshot::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The agent did this, on this subject: a skill's key or a memory's number.
     */
    public static function create(ActorReference $agent, ActivityMarkKind $kind, string $subject): self
    {
        $mark = new self();
        $mark->actor_type = $agent->actorType();
        $mark->actor_id = $agent->actorId();
        $mark->kind = $kind;
        $mark->subject = $subject;
        $mark->save();

        return $mark;
    }

    /**
     * The mark a source's first change makes, attributed to who acted and shown from when it first showed; it is kept
     * once it shows the change.
     */
    public static function createForChange(MarkChange $change): self
    {
        $mark = new self();
        $mark->chat_id = $change->address->inbox->id;
        $mark->source_type = $change->source->type;
        $mark->source_id = $change->source->id;
        $mark->actor_type = $change->origin->actor->actorType();
        $mark->actor_id = $change->origin->actor->actorId();
        $mark->first_visible_at = CarbonImmutable::parse($change->firstVisibleAt);

        return $mark;
    }

    // ----------[ Mutations ]----------

    /**
     * Shows the change's version of the source, when it is newer than the one shown: when it happened and its
     * snapshot. Answers whether it changed.
     */
    public function show(MarkChange $change): bool
    {
        if ($this->version !== null && $this->version >= $change->version) {
            return false;
        }

        $this->occurred_at = $change->origin->occurredAt();
        $this->snapshot = $change->snapshot;
        $this->version = $change->version;
        $this->saveAndAssert();
        $this->raise(new ActivityMarkShown($this->chat_id, $this->id));

        return true;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ActivityMarkResource
    {
        return ActivityMarkResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * What the mark shows: the snapshot its fact was projected with, or the one of an older mark's kind.
     *
     * @return Attribute<MarkSnapshot, never>
     */
    protected function shown(): Attribute
    {
        return Accessor::get(function () {
            if ($this->snapshot !== null) {
                return $this->snapshot;
            }

            return ActivityMarkKind::from((string) $this->kind?->value)->snapshotOf((string) $this->subject);
        });
    }

    /**
     * The mark's line in the chat.
     *
     * @return Attribute<string, never>
     */
    protected function line(): Attribute
    {
        return Accessor::get(fn () => $this->shown->line);
    }

    // ----------[ Queries ]----------

    /**
     * The mark already kept for the change's source in its chat, locked for this write; none before its first change.
     */
    public static function findLockedForChange(MarkChange $change): self|null
    {
        return self::query()->inChat($change->address->inbox->id)->forSource($change->source)->lockForUpdate()->first();
    }

    /**
     * The agent that did what the mark says.
     */
    public function author(): ActorReference
    {
        return ActorReference::fromStored($this->actor_type, $this->actor_id);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inChat(Builder $query, string $chatId): void
    {
        $query->where('chat_id', $chatId);
    }

    /**
     * The marks that stand for the source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSource(Builder $query, RecordIdentity $source): void
    {
        $query->where('source_type', $source->type)->where('source_id', $source->id);
    }
}
