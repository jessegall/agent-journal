<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\DomainModel;
use Domain\JournalLinks\Enums\GuestRequestState;
use Domain\JournalLinks\Enums\GuestRequestType;
use Domain\JournalLinks\Resources\GuestRequestResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A request of a guest to the journal, written by the guest program.
 *
 * @property string $id
 * @property string $link_id
 * @property GuestRequestType $type
 * @property string $session_digest
 * @property GuestRequestState $state
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[WithoutIncrementing]
#[Table('journal_guest_requests')]
final class GuestRequest extends DomainModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => GuestRequestType::class,
            'state' => GuestRequestState::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps what came of the request.
     */
    public function settle(GuestRequestState $state): void
    {
        $this->state = $state;

        $this->save();
    }

    /**
     * Notifies the guest program of what came of the request, once the change is committed.
     */
    public function ring(): void
    {
        self::query()->whereKey($this->id)->selectRaw("pg_notify('guest_chat', id)")->get();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): GuestRequestResource
    {
        return GuestRequestResource::from(['id' => $this->id]);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the requests nothing came of yet, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('state', GuestRequestState::Waiting)->oldest('created_at');
    }
}
