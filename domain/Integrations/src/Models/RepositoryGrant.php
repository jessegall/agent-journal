<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\Concerns\Api\RepositoryGrantRelationApi;
use Domain\Integrations\Resources\RepositoryGrantResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A repository a user lets the agents of others reach with their account, in one chat or in every chat with it on its
 * list; every repository of one owner when it has no name.
 *
 * @property string $id
 * @property string $account_id
 * @property ClearableOption<string> $inbox_id
 * @property string $host
 * @property string $owner
 * @property ClearableOption<string> $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount $account
 *
 * @method static \App\Engine\Domains\ModelQuery<static> covering(\Domain\Integrations\Dto\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sameAs(RepositoryGrant $grant)
 *
 * @mixin \Eloquent
 */
#[Table('repository_grants')]
final class RepositoryGrant extends RootModel
{
    use RepositoryGrantRelationApi;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'inbox_id' => ClearableOption::class,
            'name' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives the repository for the chat, or for every chat; what is given already stays as it is.
     *
     * @param  IntegrationAccount  $account
     * @param  RepositoryAddress  $address
     * @param  Option<string>  $inboxId  none for every chat
     * @return self
     */
    public static function create(
        IntegrationAccount $account,
        RepositoryAddress $address,
        Option $inboxId = new None(),
    ): self {
        return self::keep($account, $address->host, $address->owner, new Some($address->name), $inboxId);
    }

    /**
     * Gives what the line on the list of a chat stands for, in that chat.
     */
    public static function createForLine(IntegrationAccount $account, ChatRepository $line): self
    {
        return self::keep($account, $line->host, $line->owner, $line->name, new Some($line->inbox_id));
    }

    // ----------[ Relations ]----------

    /**
     * The account the repository is reached with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    // ----------[ Getters ]----------

    /**
     * The repository as a user reads it, or every one of its owner.
     */
    public function displayName(): string
    {
        return $this->name->map(fn (string $name): string => "{$this->owner}/{$name}")
            ->getOrElse(__('integrations.chat_panel.of_owner', ['owner' => $this->owner]));
    }

    /**
     * The repository, or an address that stands for any one of its owner.
     */
    public function address(): RepositoryAddress
    {
        return $this->name
            ->flatMap(fn (string $name): Option => RepositoryAddress::on($this->host, "{$this->owner}/{$name}"))
            ->getOrElse(RepositoryAddress::anyOf($this->host, $this->owner));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RepositoryGrantResource
    {
        return RepositoryGrantResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The grant with these values, made when there is none.
     *
     * @param  IntegrationAccount  $account
     * @param  string  $host
     * @param  string  $owner
     * @param  Option<string>  $name
     * @param  Option<string>  $inboxId
     * @return self
     */
    private static function keep(
        IntegrationAccount $account,
        string $host,
        string $owner,
        Option $name = new None(),
        Option $inboxId = new None(),
    ): self {
        $grant = new self();

        $grant->account_id = $account->id;
        $grant->inbox_id = $inboxId;
        $grant->host = $host;
        $grant->owner = $owner;
        $grant->name = $name;

        $given = self::query()->sameAs($grant)->option();

        return $given->getOrCall(static function () use ($grant): self {
            $grant->save();

            return $grant;
        });
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps what was given with the account.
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
     * Keeps what holds in the chat: given for it, or for every chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function holdingIn(Builder $query, string $inboxId): void
    {
        $query->where(static fn (Builder $chats) => $chats->whereNull('inbox_id')->orWhere('inbox_id', $inboxId));
    }

    /**
     * Keeps the grants the repository falls under: its own, and that of its whole owner.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function covering(Builder $query, RepositoryAddress $address): void
    {
        $query->where('host', $address->host)
            ->where('owner', $address->owner)
            ->where(static fn (Builder $names) => $names->whereNull('name')->orWhere('name', $address->name));
    }

    /**
     * Keeps the grant of the same account for the same repository and chat.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryGrant  $grant
     */
    #[Scope]
    protected function sameAs(Builder $query, RepositoryGrant $grant): void
    {
        $query->where('account_id', $grant->account_id)
            ->where('inbox_id', $grant->inbox_id->getOrElse(null))
            ->where('host', $grant->host)
            ->where('owner', $grant->owner)
            ->where('name', $grant->name->getOrElse(null));
    }
}
