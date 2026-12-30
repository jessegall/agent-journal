<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Data\FailAccountLoginData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\LoginWaitData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Drivers\Accounts\Events\AccountLoginChanged;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One provider login an actor runs to connect an account: the provider's own login in a container, the challenge it
 * shows, and how it ended. Its id is the folder the account takes once connected.
 *
 * @property string $id
 * @property string $actor_id
 * @property AccountProvider $provider
 * @property AccountLoginStatus $status
 * @property ClearableOption<string> $challenge_url
 * @property ClearableOption<string> $challenge_code
 * @property ClearableOption<string> $failure
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<AccountLoginWait> $waits_for
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorNewestFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('account_logins')]
final class AccountLogin extends RootModel
{
    use BelongsToOneActor;

    protected $attributes = [
        'status' => AccountLoginStatus::Starting,
        'challenge_url' => None::class,
        'challenge_code' => None::class,
        'failure' => None::class,
        'waits_for' => None::class,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'provider' => AccountProvider::class,
            'status' => AccountLoginStatus::class,
            'challenge_url' => ClearableOption::class,
            'challenge_code' => ClearableOption::class,
            'failure' => ClearableOption::class,
            'waits_for' => ClearableOption::asCast(AccountLoginWait::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's new login of the provider, starting.
     */
    public static function create(Actor $actor, StartAccountLoginData $data): self
    {
        $login = new self();

        $login->setActor($actor);
        $login->fillFromData($data);
        $login->save();

        $login->raise(new AccountLoginChanged($login->id, $login->actor_id));

        return $login;
    }

    // ----------[ Mutations ]----------

    /**
     * Shows what the login needs the user to do, and waits for it.
     */
    public function showChallenge(LoginChallengeData $challenge): void
    {
        $this->assertLive();

        $this->status = AccountLoginStatus::Waiting;
        $this->challenge_url = $challenge->url;
        $this->challenge_code = $challenge->code;

        $this->save();

        $this->raise(new AccountLoginChanged($this->id, $this->actor_id));
    }

    /**
     * Shows what the starting login waits for, and says so only when that changes.
     */
    public function showWait(LoginWaitData $wait): void
    {
        $this->assertLive();

        if ($this->waits_for->getOrElse(false) === $wait->waitsFor->getOrElse(false)) {
            return;
        }

        $this->fillFromData($wait);

        $this->save();

        $this->raise(new AccountLoginChanged($this->id, $this->actor_id));
    }

    /**
     * Ends the login with its account connected.
     */
    public function markConnected(): void
    {
        $this->endAs(AccountLoginStatus::Connected);
    }

    /**
     * Ends the login the user left, without an account; its driver is stopped at its next look.
     */
    public function cancel(): void
    {
        $this->endAs(AccountLoginStatus::Cancelled);
    }

    /**
     * Ends the login without an account, saying why.
     */
    public function fail(FailAccountLoginData $data): void
    {
        $this->assertLive();

        $this->fillFromData($data);

        $this->status = AccountLoginStatus::Failed;

        $this->save();

        $this->raise(new AccountLoginChanged($this->id, $this->actor_id));
    }

    // ----------[ Getters ]----------

    /**
     * How someone signs in to its provider.
     */
    public function signIn(): ProviderSignIn
    {
        return $this->provider->signIn();
    }

    /**
     * The connected account of the provider under the name the provider gave; none when there is none yet.
     *
     * @param  Option<string>  $accountName
     * @return Option<Account>
     */
    public function connectedAccount(Option $accountName = new None()): Option
    {
        return $accountName->flatMap(
            fn (string $name): Option => Account::query()->heldFor($this->provider)->named($name)->option(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AccountLoginResource
    {
        return AccountLoginResource::from($this);
    }

    /**
     * The login, to hand a pasted code; refused unless it waits for one.
     */
    public function acceptingCode(): self
    {
        $this->assertTakesCode();

        return $this;
    }

    // ----------[ Asserts ]----------

    /**
     * Refused when the login waits for no code from the user.
     */
    private function assertTakesCode(): void
    {
        if (! $this->isWaitingForCode()) {
            throw AccountRefused::loginTakesNoCode();
        }
    }

    /**
     * Refused when the login already ended.
     */
    private function assertLive(): void
    {
        if (! $this->status->isLive()) {
            throw AccountRefused::loginEnded();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the user still has to paste a code from the provider.
     */
    private function isWaitingForCode(): bool
    {
        return $this->status->is(AccountLoginStatus::Waiting) && $this->provider->signIn()->takesCode();
    }

    /**
     * Ends the live login with the status, and says so.
     */
    private function endAs(AccountLoginStatus $status): void
    {
        $this->assertLive();

        $this->status = $status;

        $this->save();

        $this->raise(new AccountLoginChanged($this->id, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the logins to the actor's, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function forActorNewestFirst(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->actorId())->orderByDesc('created_at')->orderByDesc('id');
    }
}
