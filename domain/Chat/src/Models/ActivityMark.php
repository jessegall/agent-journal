<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Contracts\AuthoredModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Chat\Events\ActivityMarkShown;
use Domain\Chat\Models\Concerns\BelongsToChat;
use Domain\Chat\Resources\ActivityMarkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that happened beside the talk, marked in a chat: a skill an agent read, a memory it kept or weighed. A mark
 * projected from a committed fact keeps the chat, the source it stands for, its version and the snapshot it shows; an
 * older mark keeps its type and subject.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property ActivityMarkType|null $type
 * @property string|null $subject
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $chat_id
 * @property string|null $source_type
 * @property string|null $source_id
 * @property int|null $version
 * @property CarbonImmutable|null $occurred_at
 * @property CarbonImmutable|null $first_visible_at
 * @property MarkSnapshot|null $snapshot
 * @property-read Chat|null $chat
 * @property-read string $line
 * @property-read RecordMetadata $record_metadata
 * @property-read MarkSnapshot $shown
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ActivityMark extends JournalModel implements AuthoredModel
{
    use BelongsToChat;
    use Linkable;

    protected $table = 'chat_activity_marks';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityMarkType::class,
            'version' => 'integer',
            'occurred_at' => 'immutable_datetime',
            'first_visible_at' => 'immutable_datetime',
            'snapshot' => MarkSnapshot::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The agent did this, on this subject (a skill's key or a memory's number), shown in this chat.
     */
    public static function create(Chat $chat, ActorReference $agent, ActivityMarkType $type, string $subject): self
    {
        $mark = new self();
        $mark->assignToChat($chat->id);
        $mark->actor_type = $agent->actorType();
        $mark->actor_id = $agent->actorId();
        $mark->type = $type;
        $mark->subject = $subject;
        $mark->save();

        return $mark;
    }

    /**
     * The mark a source's first change makes, attributed to who acted, shown from when it first showed and showing the
     * change.
     */
    public static function createForChange(Chat $chat, MarkChange $change): self
    {
        $mark = new self();
        $mark->assignToChat($chat->id);
        $mark->source_type = $change->source->type;
        $mark->source_id = $change->source->id;
        $mark->actor_type = $change->origin->actor->actorType();
        $mark->actor_id = $change->origin->actor->actorId();
        $mark->first_visible_at = CarbonImmutable::parse($change->firstVisibleAt);
        $mark->show($change);

        return $mark;
    }

    // ----------[ Mutations ]----------

    /**
     * Shows the change's version of the source, when it is newer than the one shown: when it happened and its
     * snapshot. Answers whether it changed.
     */
    public function show(MarkChange $change): bool
    {
        if ($this->hasNewerMark($change)) {
            return false;
        }

        $this->occurred_at = $change->origin->occurredAt();
        $this->snapshot = $change->snapshot;
        $this->version = $change->version;
        $this->saveAndAssert();
        $this->raise(new ActivityMarkShown($this->chat_id, $this->id));

        return true;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ActivityMarkResource
    {
        return ActivityMarkResource::from($this);
    }

    /**
     * The agent that did what the mark says.
     */
    public function author(): ActorReference
    {
        return ActorReference::fromStored($this->actor_type, $this->actor_id);
    }

    // ----------[ Accessors ]----------

    /**
     * What the mark shows: the snapshot its fact was projected with, or the one of an older mark's type.
     *
     * @return Attribute<MarkSnapshot, never>
     */
    protected function shown(): Attribute
    {
        return Accessor::get(function () {
            if ($this->snapshot !== null) {
                return $this->snapshot;
            }

            return ActivityMarkType::from((string) $this->type?->value)->snapshotOf((string) $this->subject);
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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class, 'chat_id');
    }

    // ----------[ Scopes ]----------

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

    /** @phpstan-assert-if-true !=null $this->version */
    private function hasNewerMark(MarkChange $change): bool
    {
        return $this->version !== null && $this->version >= $change->version;
    }
}
