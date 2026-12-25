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
use Override;

/**
 * What a user set for an account in a chat.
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
    protected function ofProvider(Builder $query, string $provider): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forProvider($provider));
    }
}
