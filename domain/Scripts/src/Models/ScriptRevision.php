<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Models\Concerns\Api\ScriptRevisionRelationApi;
use Domain\Scripts\Resources\ScriptRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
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
 * @property-read ClearableOption<CompiledScriptData> $compiled
 * @property-write CompiledScriptData|Option<CompiledScriptData> $compiled
 * @property-read Script $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('script_revisions')]
final class ScriptRevision extends ChildModel
{
    use BelongsToOneActor;
    use MatchesNumber;
    use ScriptRevisionRelationApi;

    /**
     * {@inheritDoc}
     *
     * @column compiled \App\Engine\Options\ClearableOption<\Domain\Scripts\Data\CompiledScriptData>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'compiled' => ClearableOption::asCast(CompiledScriptData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new revision of the script, numbered one past its last, holding the script's source and the script compiled.
     */
    public static function create(Script $script, Actor $actor, CompiledScriptData $compiled): self
    {
        $revision = new self();

        $revision->setActor($actor);

        $revision->setScript($script);

        $revision->source = $script->source;
        $revision->compiled = $compiled;

        $revision->save();

        return $revision;
    }

    // ----------[ Mutations ]----------

    /**
     * Compiles the revision's text again when it reads with what the journal holds now; else it keeps what it had.
     */
    public function compileAgain(): void
    {
        $isReadable = ScriptValidator::problemsOf(ScriptParser::parse($this->source)) === [];

        if ($isReadable) {
            $this->compiled = CompiledScriptData::ofSource($this->source);

            $this->save();
        }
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

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptRevisionResource
    {
        return ScriptRevisionResource::from($this);
    }
}
