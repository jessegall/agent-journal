<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\Concerns\Api\ChatAccountRelationApi;
use Domain\Integrations\Resources\ChatAccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What a user set for an account in a chat.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $account_id
 * @property ChatAccountAccess $access
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount $account
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccountOwner(string $ownerActorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forChats(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(string $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> setTo(\Domain\Integrations\Enums\ChatAccountAccess $access)
 * @method static \App\Engine\Domains\ModelQuery<static> turnedOn()
 *
 * @mixin \Eloquent
 */
#[Table('chat_accounts')]
final class ChatAccount extends RootModel
{
    use ChatAccountRelationApi;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return ['access' => ChatAccountAccess::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Sets what the agents of the chat may do with the account, in the place of what was set before.
     */
    public static function create(IntegrationAccount $account, string $inboxId, ChatAccountAccess $access): self
    {
        throw_unless(in_array($access, $account->chatAccesses(), true), IntegrationAccountRefused::unavailable());

        $set = self::query()->forChat($inboxId)->forAccount($account->id)->option()
            ->getOrCall(static fn (): self => new self());

        $set->inbox_id = $inboxId;
        $set->account_id = $account->id;
        $set->access = $access;

        $set->save();

        return $set;
    }

    /**
     * Has the chat work with this account of GitHub alone.
     */
    public static function chooseGithub(IntegrationAccount $account, string $inboxId): self
    {
        self::query()->forChat($inboxId)->forProvider($account->provider)->delete();

        return self::create($account, $inboxId, ChatAccountAccess::All);
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The account it is set for.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatAccountResource
    {
        return ChatAccountResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps what is set in the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forChat(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Keeps what is set for the account.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     */
    #[Scope]
    protected function forAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * Keeps what is set in the chats.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function forChats(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds);
    }

    /**
     * Keeps the accounts that are set to it.
     *
     * @param  Builder<self>  $query
     * @param  ChatAccountAccess  $access
     */
    #[Scope]
    protected function setTo(Builder $query, ChatAccountAccess $access): void
    {
        $query->where('access', $access);
    }

    /**
     * Keeps what is set for the accounts of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $ownerActorId
     */
    #[Scope]
    protected function forAccountOwner(Builder $query, string $ownerActorId): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forOwners([$ownerActorId]));
    }

    /**
     * Keeps the accounts that are on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnedOn(Builder $query): void
    {
        $query->where('access', '!=', ChatAccountAccess::Off);
    }

    /**
     * Keeps the accounts of the service.
     *
     * @param  Builder<self>  $query
     * @param  string  $provider
     */
    #[Scope]
    protected function forProvider(Builder $query, string $provider): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forProvider($provider));
    }
}
