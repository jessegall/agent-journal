<?php

declare(strict_types=1);

namespace App\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Dto\CreateFirstUserData;
use App\Engine\Actors\Exceptions\SetupClosed;
use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\EventRaiser;
use App\Engine\Options\Option;
use App\Events\UserCreated;
use App\Events\UserTwoStepConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Override;

/**
 * A user who signs in, on Laravel's default login; signed in, they act in the journal as this actor.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $first_name
 * @property string $last_name
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property-read \App\Engine\Actors\Models\Actor $actor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withEmail(string $email)
 *
 * @mixin \Eloquent
 */
#[Table('users')]
final class User extends Auth\User implements Actor, EventRaiser
{
    use ActsAsActor;
    use HasUlids;
    use RaisesEvents;
    use TwoFactorAuthenticatable;

    /**
     * How many minutes the backup codes can be looked at once two-step sign-in is on.
     */
    private const int CODES_SHOWN_MINUTES = 10;

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The journal's first user.
     */
    public static function createFirst(CreateFirstUserData $data): self
    {
        self::assertNoUserExists();

        $user = new self();

        $user->first_name = $data->firstName;
        $user->last_name = $data->lastName;
        $user->email = $data->email;
        $user->password = $data->password;
        $user->name = trim("{$data->firstName} {$data->lastName}");

        $user->save();

        $user->raise(new UserCreated($user->actorId()));

        return $user;
    }

    /**
     * The user an actor is; refused for an actor that is no user.
     */
    public static function ofActor(Actor $actor): self
    {
        return self::query()->findOrFail($actor->actorId());
    }

    /**
     * The user who signs in with the email; refused for an email no user has.
     */
    public static function ofEmail(string $email): self
    {
        return self::query()->withEmail($email)->firstOrFail();
    }

    // ----------[ Mutations ]----------

    /**
     * Turns two-step sign-in on once the user gave a code that matches their secret.
     */
    public function confirmTwoStep(): void
    {
        $this->two_factor_confirmed_at = Carbon::now()->toImmutable();

        $this->save();

        $this->raise(new UserTwoStepConfirmed($this->actorId()));
    }

    /**
     * Whether the user turned two-step sign-in on in the last minutes, while the backup codes are still shown.
     */
    public function hasJustConfirmedTwoStep(): bool
    {
        return Option::fromValue($this->two_factor_confirmed_at)
            ->map(static fn (CarbonImmutable $time): CarbonImmutable => $time->addMinutes(self::CODES_SHOWN_MINUTES))
            ->filter(static fn (CarbonImmutable $hidden): bool => $hidden->isFuture())
            ->isDefined();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a first user once the journal has one.
     *
     * @throws SetupClosed
     */
    private static function assertNoUserExists(): void
    {
        if (self::query()->exists()) {
            throw SetupClosed::firstUserExists();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The user shares the id of its actor.
     */
    protected static function actorColumn(): string
    {
        return 'id';
    }

    // ----------[ Scopes ]----------

    /**
     * The user who signs in with the email.
     *
     * @param  Builder<self>  $query
     * @param  string  $email
     */
    #[Scope]
    protected function withEmail(Builder $query, string $email): void
    {
        $query->where('email', $email);
    }
}
