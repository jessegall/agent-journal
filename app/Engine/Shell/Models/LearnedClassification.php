<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Dto\CreateLearnedClassificationData;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\Shell\Events\ShellClassificationUpdated;
use App\Engine\Shell\Lines\Enums\Action;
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
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forShape(string $shape)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
final class LearnedClassification extends RootModel
{
    use BelongsToOneActor;

    protected $table = 'shell_dynamic_learned_classifications';

    // ----------[ Constructors ]----------

    /**
     * Creates the actions an actor gave for a shape.
     *
     * @param  Actor  $actor
     * @param  CreateLearnedClassificationData  $data
     * @return self
     */
    public static function create(Actor $actor, CreateLearnedClassificationData $data): self
    {
        $classification = new self();

        $classification->setActor($actor);
        $classification->fillFromData($data, self::storedValueOf(...));
        $classification->save();

        $classification->raise(new ShellClassificationCreated($classification->actor_id, $classification->shape));

        return $classification;
    }

    // ----------[ Mutations ]----------

    /**
     * Replaces the actions of the shape with the ones an actor gave.
     */
    public function updateActions(Actor $actor, LearnShellClassificationData $data): void
    {
        $this->actions = self::storedActions($data->actions);

        $this->setActor($actor);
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

    /**
     * The actions the actor gave for the shape.
     *
     * @return list<Action>
     */
    public function givenActions(): array
    {
        $stored = explode(',', $this->actions);
        $names = array_filter($stored);
        $actions = array_map(Action::from(...), $names);

        return array_values($actions);
    }

    // ----------[ Internals ]----------

    /**
     * The value an action is stored as.
     */
    private static function valueOf(Action $action): string
    {
        return $action->value;
    }

    /**
     * The value stored for a given value: the actions as one text of their names, any other value as given.
     */
    private static function storedValueOf(mixed $value, string $property): mixed
    {
        if ($property !== 'actions') {
            return $value;
        }

        return self::storedActions($value);
    }

    /**
     * The actions as one text of their names.
     *
     * @param  list<Action>  $actions
     * @return string
     */
    private static function storedActions(array $actions): string
    {
        $values = array_map(self::valueOf(...), $actions);

        return implode(',', $values);
    }

    // ----------[ Scopes ]----------

    /**
     * Narrows the query to the classification of one shape.
     *
     * @param  Builder<self>  $query
     * @param  string  $shape
     */
    #[Scope]
    protected function forShape(Builder $query, string $shape): void
    {
        $query->where('shape', $shape);
    }
}
