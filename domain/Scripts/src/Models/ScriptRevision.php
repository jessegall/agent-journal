<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Scripts\Events\ScriptRevisionCreated;
use Domain\Scripts\Resources\ScriptRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One saved revision of a script: its number and the source saved from the working copy.
 *
 * @property string $id
 * @property string $script_id
 * @property string $actor_id
 * @property int $number
 * @property string $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Script $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('script_revisions')]
final class ScriptRevision extends ChildModel
{
    // ----------[ Constructors ]----------

    /**
     * A new revision of the script, numbered one past its last, holding the script's working copy.
     */
    public static function create(Script $script, Actor $actor): self
    {
        $number = (int) $script->revisions()->max('number') + 1;

        $revision = new self();
        $revision->script_id = $script->id;
        $revision->actor_id = $actor->getKey();
        $revision->number = $number;
        $revision->source = $script->workingCopy();
        $revision->save();
        $revision->raise(new ScriptRevisionCreated($script->id, $revision->id));

        return $revision;
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptRevisionResource
    {
        return ScriptRevisionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Script, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Script::class, 'script_id');
    }
}
