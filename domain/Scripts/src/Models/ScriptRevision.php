<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Scripts\Resources\ScriptRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One revision of a script: its number and the source it had then.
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
     * A new revision of the script, numbered one past its last, holding the script's source.
     */
    public static function create(Script $script, Actor $actor): self
    {
        $newest = $script->firstNewestRevision()->map(static fn (self $revision): int => $revision->number);
        $number = $newest->getOrElse(0) + 1;

        $revision = new self();
        $revision->script_id = $script->id;
        $revision->actor_id = $actor->getKey();
        $revision->number = $number;
        $revision->source = $script->source;
        $revision->save();

        return $revision;
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): ScriptRevisionResource
    {
        return ScriptRevisionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Script, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Script::class, 'script_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the revisions from the newest number to the oldest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }
}
