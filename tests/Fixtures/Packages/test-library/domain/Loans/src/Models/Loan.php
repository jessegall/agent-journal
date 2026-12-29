<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Extension\TestLibrary\Loans\Data\CreateLoanData;
use Extension\TestLibrary\Loans\Data\LoanListItemData;
use Extension\TestLibrary\Loans\Events\LoanCreated;
use Extension\TestLibrary\Loans\Events\LoanEvent;
use Extension\TestLibrary\Loans\Resources\LoanResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A loan.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $shelf_id
 * @property string $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onShelves(list<string> $shelfIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('test_library_loans')]
#[ReloadSignal(LoanEvent::class)]
final class Loan extends RootModel implements ListedRecord
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * Creates a loan of the actor.
     */
    public static function create(Actor $actor, CreateLoanData $data): self
    {
        $loan = new self();

        $loan->setActor($actor);
        $loan->fillFromData($data);
        $loan->save();
        $loan->raise(new LoanCreated($loan->id));

        return $loan;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LoanResource
    {
        return LoanResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return LoanListItemData::fromLoan($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders them from the most recently created first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * Selects those of the shelves, the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $shelfIds
     */
    #[Scope]
    protected function onShelves(Builder $query, array $shelfIds): void
    {
        $query->whereIn('shelf_id', $shelfIds)->oldest('id');
    }
}
