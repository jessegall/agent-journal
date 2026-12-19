<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use App\Deprecated\Actors\ActorReference;
use Domain\Core\Agents\Models\Agent;
use App\Deprecated\Assignments\Contracts\Assignable;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Contracts\Commentable;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
