<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A provider login the journal holds, named by the folder it lies in: the engine's own root.
 *
 * @property string $id
 * @property AccountProvider $provider
 * @property string $label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('accounts')]
final class Account extends RootModel
{
    protected function casts(): array
    {
        return ['provider' => AccountProvider::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The login in this folder as an account; refused when the folder holds no login of its provider.
     */
    public static function create(CreateAccountData $data, bool $isLoginHeld): self
    {
        self::assertLoginHeld($data, $isLoginHeld);

        $account = new self();
        $account->id = $data->folderId;
        $account->provider = $data->provider;
        $account->label = $data->label;
        $account->save();

        return $account;
    }

    /**
     * The login a provider login left in its folder as an account; refused when the folder holds no login.
     */
    public static function createForLogin(AccountLogin $login, bool $isLoginHeld): self
    {
        if (! $isLoginHeld) {
            throw AccountRefused::loginMissing($login->id, $login->provider->value);
        }

        $account = new self();
        $account->id = $login->id;
        $account->provider = $login->provider;
        $account->label = $login->label;
        $account->save();

        return $account;
    }

    // ----------[ Getters ]----------

    public function asResource(): AccountResource
    {
        return AccountResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refused when the account's login is not of the program's provider.
     */
    public function assertProvider(AccountProvider $provider): void
    {
        if ($this->isOtherProvider($provider)) {
            throw AccountRefused::providerMismatch($this->id, $provider->value);
        }
    }

    /**
     * Throws when the account's folder holds no login.
     */
    private static function assertLoginHeld(CreateAccountData $data, bool $isLoginHeld): void
    {
        if (! $isLoginHeld) {
            throw AccountRefused::loginMissing($data->folderId, $data->provider->value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the account belongs to another provider.
     */
    private function isOtherProvider(AccountProvider $provider): bool
    {
        return $this->provider !== $provider;
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the accounts newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
