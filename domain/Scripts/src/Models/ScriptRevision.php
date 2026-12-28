<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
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
 * @property ClearableOption<CompiledScriptData> $compiled
 * @property ClearableOption<string> $approved_by_actor_id
 * @property-read Script $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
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
     * Who approved the revision is internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['approved_by_actor_id'];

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
            'approved_by_actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new revision of the script, numbered one past its last, holding the script's source and the script compiled;
     * what a user writes needs no approval of another.
     */
    public static function create(Script $script, Actor $actor, CompiledScriptData $compiled): self
    {
        $revision = new self();

        $revision->setActor($actor);

        $revision->setScript($script);

        $revision->source = $script->source;
        $revision->compiled = $compiled;

        // What reaches nobody but its writer needs no user, so it takes the place of the version that ran before.
        if (new UserActorType()->includes($actor) || ! $revision->needsApprovalFor($script->actor_id)) {
            $revision->approved_by_actor_id = $actor->actorId();
        }

        $revision->save();

        return $revision;
    }

    // ----------[ Mutations ]----------

    /**
     * Lets the revision run for others than its writer, as the user approves.
     */
    public function approve(Actor $user): void
    {
        $this->approved_by_actor_id = $user->actorId();

        $this->save();
    }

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

    // ----------[ Predicates ]----------

    /**
     * Whether a user approved the revision or wrote it, or it reaches nobody but its writer.
     */
    public function isApproved(): bool
    {
        return $this->approved_by_actor_id->isDefined();
    }

    /**
     * Whether the revision waits for a user, as it would run for others than its writer: one of its blocks does, or the
     * script belongs to somebody else.
     */
    public function needsApprovalFor(string $scriptOwnerId): bool
    {
        $compiled = $this->compiled;
        $reachesOthers = $compiled->filter(static fn (CompiledScriptData $found): bool => $found->reachesOthers());

        return ! $this->isApproved() && ($reachesOthers->isDefined() || $this->actor_id !== $scriptOwnerId);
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
