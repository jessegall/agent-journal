<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\Shell\Events\ShellClassificationUpdated;
use App\Engine\Shell\Resources\LearnedClassificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The actions an agent gave for a segment shape the journal could not classify, kept in the shell's classification
 * database where a rebuild never clears it.
 *
 * @property string $id
 * @property string $shape
 * @property string $program
 * @property string $actions
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofShape(string $shape)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
final class LearnedClassification extends RootModel
{
    protected $table = 'shell_dynamic_learned_classifications';

    // ----------[ Constructors ]----------

    /**
     * Creates the actions an actor gave for a shape.
     *
     * @param  list<Action>  $actions
     * @return self
     */
    public static function create(Actor $actor, string $shape, string $program, array $actions): self
    {
        $values = array_map(self::valueOf(...), $actions);
        $classification = new self();

        $classification->shape = $shape;
        $classification->program = $program;
        $classification->actions = implode(',', $values);
        $classification->actor_id = $actor->getKey();

        $classification->save();

        $classification->raise(new ShellClassificationCreated($classification->actor_id, $shape));

        return $classification;
    }

    // ----------[ Mutations ]----------

    /**
     * Replaces the actions of the shape with the ones an actor gave.
     *
     * @param  list<Action>  $actions
     */
    public function updateActions(Actor $actor, array $actions): void
    {
        $values = array_map(self::valueOf(...), $actions);

        $this->actions = implode(',', $values);
        $this->actor_id = $actor->getKey();

        $this->save();

        $this->raise(new ShellClassificationUpdated($this->actor_id, $this->shape));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getConnectionName(): string
    {
        return (string) config('journal.shell.connection');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LearnedClassificationResource
    {
        return LearnedClassificationResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The value an action is stored as.
     */
    private static function valueOf(Action $action): string
    {
        return $action->value;
    }

    // ----------[ Scopes ]----------

    /**
     * Narrows the query to the classification of one shape.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofShape(Builder $query, string $shape): void
    {
        $query->where('shape', $shape);
    }
}
