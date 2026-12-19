<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Models;

use App\Engine\Actors\Contracts;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Events\ActorCreated;
use Domain\Core\Actors\Events\ActorUpdated;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Override;

/**
 * Someone who acts, named by its id: the root of the Actors domain.
 *
 * @implements ApiRecordProvider<ActorResource>
 *
 * @property string $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $name
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('actors')]
final class Actor extends RootModel implements ApiRecordProvider, Contracts\Actor
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['name' => Option::NONE];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['name' => ClearableOption::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new actor.
     */
    public static function create(): self
    {
        $actor = new self();

        $actor->save();

        $actor->raise(new ActorCreated($actor->actorId()));

        return $actor;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the actor the name it goes by.
     */
    public function updateWith(UpdateActorData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new ActorUpdated($this->actorId()));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return (string) $this->getKey();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return $this->name->getOrElse(__('actors.actor.unnamed'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ActorResource
    {
        return ActorResource::from($this);
    }
}
