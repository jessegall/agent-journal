<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Models\Concerns\Api\ChatGithubAccountRelationApi;
use Domain\Integrations\Resources\ChatGithubAccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The GitHub account the agents of a chat work with, as its owner chose for that chat.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $account_id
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
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_github_accounts')]
final class ChatGithubAccount extends RootModel
{
    use ChatGithubAccountRelationApi;
    // ----------[ Constructors ]----------

    /**
     * Gives the chat the account, in the place of the one it had.
     */
    public static function create(IntegrationAccount $account, string $inboxId): self
    {
        $chosen = self::query()->forChat($inboxId)->option()->getOrCall(static fn (): self => new self());

        $chosen->inbox_id = $inboxId;
        $chosen->account_id = $account->id;

        $chosen->save();

        return $chosen;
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
     * The account the chat uses.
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
    public function asResource(): ChatGithubAccountResource
    {
        return ChatGithubAccountResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the account of the chat.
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
     * Keeps the accounts of the chats.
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
     * Keeps the choices of the account.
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
     * Keeps the choices of an account the actor owns.
     *
     * @param  Builder<self>  $query
     * @param  string  $ownerActorId
     */
    #[Scope]
    protected function forAccountOwner(Builder $query, string $ownerActorId): void
    {
        $query->whereIn('account_id', IntegrationAccount::query()->forOwners([$ownerActorId])->select('id'));
    }
}
