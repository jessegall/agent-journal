<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ActivityMarkKind;
use Domain\Chat\Resources\ActivityMarkResource;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Something an agent did beside talking, marked in its chat: a skill it read or a memory it kept or weighed.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property ActivityMarkKind $kind
 * @property string $subject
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
        return ['kind' => ActivityMarkKind::class];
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
     * The mark's line in the chat.
     *
     * @return Attribute<string, never>
     */
    protected function line(): Attribute
    {
        return Accessor::get(fn () => $this->kind->line($this->subject));
    }

    // ----------[ Queries ]----------

    /**
     * The agent that did what the mark says.
     */
    public function author(): ActorReference
    {
        return ActorReference::fromStored($this->actor_type, $this->actor_id);
    }
}
