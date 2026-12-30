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
 * @property bool $is_chosen
 * @property-read IntegrationAccount $account
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> chosenByUser()
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccountOwner(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forChats(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> setTo(\Domain\Integrations\Enums\ChatAccountAccess $access)
 * @method static \App\Engine\Domains\ModelQuery<static> turnedOff()
 * @method static \App\Engine\Domains\ModelQuery<static> turnedOn()
 * @method static \App\Engine\Domains\ModelQuery<static> unchosen()
 *
 * @mixin \Eloquent
 */
#[Table('chat_accounts')]
final class ChatAccount extends RootModel
{
    use ChatAccountRelationApi;

    /**
     * The most chats written with one statement, well below the 65,535 values Postgres takes in one.
     */
    private const int ROWS_IN_ONE_INSERT = 5000;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'access' => ChatAccountAccess::class,
            'is_chosen' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Sets what the agents of the chat may do with the account, as its user chose, in the place of what was set before.
     */
    public static function create(IntegrationAccount $account, string $inboxId, ChatAccountAccess $access): self
    {
        throw_unless(in_array($access, $account->chatAccesses(), true), IntegrationAccountRefused::unavailable());

        $set = self::query()->forChat($inboxId)->forAccount($account->id)->option()
            ->getOrCall(static fn (): self => new self());

        $set->inbox_id = $inboxId;
        $set->account_id = $account->id;
        $set->access = $access;
        $set->is_chosen = true;

        $set->save();

        return $set;
    }

    /**
     * Keeps what the account is now in the chats where its user chose nothing, so it stays that when they change what it
     * is in new chats. It counts as long as the account would be on there without a choice.
     *
     * @param  IntegrationAccount  $account
     * @param  list<string>  $inboxIds
     */
    public static function createUnchosen(IntegrationAccount $account, array $inboxIds): void
    {
        foreach (array_chunk($inboxIds, self::ROWS_IN_ONE_INSERT) as $part) {
            $kept = array_map(static fn (string $inboxId): array => [
                'inbox_id' => $inboxId,
                'account_id' => $account->id,
                'access' => $account->new_chats,
                'is_chosen' => false,
            ], $part);

            new self()->newQuery()->fillAndInsert($kept);
        }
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
     * What is set for any of the accounts.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function forAccounts(Builder $query, array $accountIds): void
    {
        $query->whereIn('account_id', $accountIds);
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
     * @param  string  $actorId
     */
    #[Scope]
    protected function forAccountOwner(Builder $query, string $actorId): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forOwners([$actorId]));
    }

    /**
     * Keeps what a user chose, and not what the journal kept itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function chosenByUser(Builder $query): void
    {
        $query->where('is_chosen', true);
    }

    /**
     * Keeps what the journal kept itself, when a user changed what an account is in new chats.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unchosen(Builder $query): void
    {
        $query->where('is_chosen', false);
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
     * Keeps what a user turned off.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnedOff(Builder $query): void
    {
        $query->chosenByUser()->where('access', ChatAccountAccess::Off);
    }
}
