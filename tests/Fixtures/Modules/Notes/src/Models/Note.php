<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Assignments\Contracts\Assignable;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\HasUlidKey;
use App\Models\Support\JournalBuilder;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Support\Data\RecordIdentity;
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
final class Note extends Model implements Assignable, Commentable, Identifiable, LockingModel, Numbered
{
    use BelongsToOneActor;
    use BuildsJournalQueries;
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
