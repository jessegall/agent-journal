<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Assignments\Contracts\Assignable;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\HasNumber;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Tests\Fixtures\Modules\Notes\Policies\NotePolicy;

/**
 * A note an agent writes while it works. Only the actor that wrote it reads it; a user reads every note.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['text'])]
#[Table('module_notes')]
#[UsePolicy(NotePolicy::class)]
final class Note extends Model implements Assignable, Commentable, Numbered, Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use BelongsToOneActor;
    use HasNumber;
    use HasUlidKey;
    use Linkable;

    public function saveFor(string $agentId): void
    {
        $this->belongTo(ActorReference::ofClass(Agent::class, $agentId));
        $this->save();
    }

    /**
     * Whether the actor wrote this note.
     */
    public function isWrittenBy(ActorReference $actor): bool
    {
        return $this->actor_type === $actor->type && $this->actor_id === $actor->id;
    }

    public function assignmentIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }
}
