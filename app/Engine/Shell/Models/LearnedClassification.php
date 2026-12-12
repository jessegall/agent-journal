<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\Shell\Resources\LearnedClassificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The actions an agent gave for a segment shape the journal could not classify, kept in the shell's classification
 * database where a rebuild never clears it.
 *
 * @property string $id
 * @property string $shape
 * @property string $program
 * @property string $actions
 * @property string $actor_id
 */
final class LearnedClassification extends RootModel
{
    protected $table = 'shell_dynamic_learned_classifications';

    // ----------[ Constructors ]----------

    /**
     * Creates or replaces the actions an actor gave for a shape.
     *
     * @param  list<Action>  $actions
     * @return self
     */
    public static function create(Actor $actor, string $shape, string $program, array $actions): self
    {
        $classification = self::query()->ofShape($shape)->option()->getOrCall(self::newOf(...));
        $classification->shape = $shape;
        $classification->program = $program;
        $classification->actions = implode(',', array_map(self::valueOf(...), $actions));
        $classification->actor_id = $actor->getKey();
        $classification->save();
        $classification->raise(new ShellClassificationCreated($classification->actor_id, $shape));

        return $classification;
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

    // ----------[ Getters ]----------

    public function getConnectionName(): string
    {
        return (string) config('journal.shell.connection');
    }

    public function asResource(): LearnedClassificationResource
    {
        return LearnedClassificationResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * A classification not stored yet.
     */
    private static function newOf(): self
    {
        return new self();
    }

    /**
     * The value an action is stored as.
     */
    private static function valueOf(Action $action): string
    {
        return $action->value;
    }
}
