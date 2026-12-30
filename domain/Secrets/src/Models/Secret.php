<?php

declare(strict_types=1);

namespace Domain\Secrets\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Secrets\Data\SecretActionsData;
use Domain\Secrets\Data\SecretListItemData;
use Domain\Secrets\Data\SecretReaderData;
use Domain\Secrets\Dto\SealedSecret;
use Domain\Secrets\Events\SecretCreated;
use Domain\Secrets\Events\SecretDeleted;
use Domain\Secrets\Events\SecretEvent;
use Domain\Secrets\Events\SecretReplaced;
use Domain\Secrets\Exceptions\SecretRefused;
use Domain\Secrets\Resources\SecretResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A key or password a user saved under a name. Only its sealed reference is kept here, and nothing gives the value back.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $reference
 * @property Carbon $replaced_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('secrets')]
#[LeadingActionSignal]
#[ReloadSignal(SecretEvent::class)]
final class Secret extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use BelongsToOneActor;

    /**
     * The most secrets shown in a choice list.
     */
    public const int CHOICE_LIMIT = 100;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['replaced_at' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * A new secret of the actor; refused when the actor has one with the name.
     */
    public static function create(Actor $actor, SealedSecret $sealed): self
    {
        self::assertNameIsFree($actor, $sealed->name);

        $secret = new self();

        $secret->setActor($actor);

        $secret->fillFromData($sealed);

        $secret->replaced_at = now();

        $secret->save();

        $secret->raise(new SecretCreated($secret->id, $secret->actor_id));

        return $secret;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the secret another value under the same name and token; not found for anyone but its owner.
     */
    public function replace(Actor $actor, SealedSecret $sealed): void
    {
        $this->assertHeldBy($this->actor_id, $actor);

        $this->reference = $sealed->reference;
        $this->replaced_at = now();

        $this->save();

        $this->raise(new SecretReplaced($this->id, $this->actor_id));
    }

    /**
     * Deletes the secret; not found for anyone but its owner.
     */
    public function remove(Actor $actor): void
    {
        $this->assertHeldBy($this->actor_id, $actor);

        $this->removeWithOwner();
    }

    /**
     * Deletes the secret as its owner leaves the journal.
     */
    public function removeWithOwner(): void
    {
        $this->delete();

        $this->raise(new SecretDeleted($this->id, $this->actor_id));
    }

    // ----------[ Getters ]----------

    /**
     * The value itself, for a program that may use it.
     */
    public function openWith(SecretStorage $secrets): string
    {
        return $secrets->open($this->reference, SealedSecret::ownerOf($this->actor_id));
    }

    /**
     * What stands in a message in place of the value.
     */
    public function token(): string
    {
        return $this->asResource()->token();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SecretResource
    {
        return SecretResource::from($this);
    }

    /**
     * The secret with its token and when its value was last changed.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return SecretReaderData::from($this);
    }

    /**
     * The secret as an item of its list, linking to its page.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return SecretListItemData::from($this);
    }

    /**
     * Replacing its value and deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return SecretActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name the actor used already.
     */
    private static function assertNameIsFree(Actor $actor, string $name): void
    {
        if (self::query()->forActor($actor)->named($name)->exists()) {
            throw SecretRefused::nameTaken();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the secrets with the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * Orders the secrets by their names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }
}
