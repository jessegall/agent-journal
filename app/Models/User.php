<?php

declare(strict_types=1);

namespace App\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Dto\CreateFirstUserData;
use App\Engine\Actors\Exceptions\SetupClosed;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\EventRaiser;
use App\Engine\Options\Option;
use App\Events\ActorLeft;
use App\Events\UserCreated;
use App\Events\UserTwoStepConfirmed;
use App\Events\UserUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Override;
use SensitiveParameter;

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
 * @property bool $is_owner
 * @property CarbonImmutable|null $joined_at
 * @property-read \App\Engine\Actors\Models\Actor $actor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstOwner()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> owners()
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
            'is_owner' => 'boolean',
            'joined_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The journal's first user, who is its owner.
     */
    public static function createFirst(CreateFirstUserData $data): self
    {
        self::assertNoUserExists();

        $user = new self();

        $user->first_name = $data->firstName;
        $user->last_name = $data->lastName;
        $user->email = $data->email;
        $user->password = $data->password;
        $user->is_owner = true;
        $user->name = trim("{$data->firstName} {$data->lastName}");
        $user->joined_at = CarbonImmutable::now();

        $user->save();

        $user->raise(new UserCreated($user->actorId()));

        return $user;
    }

    /**
     * A user an owner adds, who cannot sign in until they join with a password of their own.
     */
    public static function invite(self $owner, string $firstName, string $lastName, string $email): self
    {
        $owner->assertIsOwner();

        if (self::query()->whereRaw('lower(email) = lower(?)', [$email])->exists()) {
            throw UserRefused::emailTaken();
        }

        $user = new self();

        $user->first_name = $firstName;
        $user->last_name = $lastName;
        $user->email = $email;
        $user->is_owner = false;
        $user->name = trim("{$firstName} {$lastName}");
        // Nobody knows it, so the user signs in only after choosing their own.
        $user->password = Str::random(64);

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
     * Lets an added user in with the password they chose.
     */
    public function join(#[SensitiveParameter] string $password): void
    {
        $this->assertNotJoined();

        $this->password = $password;
        $this->joined_at = CarbonImmutable::now();

        $this->save();

        $this->raise(new UserUpdated($this->actorId()));
    }

    /**
     * Makes the user an owner, or no owner any more; refused for one who
     * has not joined, whose link would let anybody in.
     */
    public function changeRole(self $owner, bool $isOwner): void
    {
        $owner->assertIsOwner();

        if ($isOwner) {
            $this->assertHasJoined();
        } else {
            $this->assertAnotherOwnerStays();
        }

        $this->is_owner = $isOwner;

        $this->save();

        $this->raise(new UserUpdated($this->actorId()));
    }

    /**
     * Deletes the user; their actor stays, so what they wrote keeps their name.
     */
    public function deleteBy(self $owner): void
    {
        $owner->assertIsOwner();

        $this->assertIsNot($owner);

        $this->delete();

        $this->raise(new ActorLeft($this->actorId(), $owner->actorId()));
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

    // ----------[ Predicates ]----------

    /**
     * Whether the user chose a password, and so can sign in.
     */
    public function hasJoined(): bool
    {
        return Option::fromValue($this->joined_at)->isDefined();
    }

    /**
     * Whether the actor is a user and an owner of the journal.
     */
    public static function ownsJournal(string $actorId): bool
    {
        return self::query()->whereKey($actorId)->where('is_owner', true)->exists();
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

    /**
     * Refuses a user who does not manage the users.
     */
    private function assertIsOwner(): void
    {
        if (! $this->is_owner) {
            throw UserRefused::notAnOwner();
        }
    }

    /**
     * Refuses a user who has not joined yet.
     */
    private function assertHasJoined(): void
    {
        if (! $this->hasJoined()) {
            throw UserRefused::notJoined();
        }
    }

    /**
     * Refuses a change that leaves the journal without an owner who can sign in.
     */
    private function assertAnotherOwnerStays(): void
    {
        $others = self::query()->whereKeyNot($this->id)->where('is_owner', true)->whereNotNull('joined_at');

        if ($others->doesntExist()) {
            throw UserRefused::lastOwner();
        }
    }

    /**
     * Asserts that the user did not join yet.
     */
    private function assertNotJoined(): void
    {
        if ($this->hasJoined()) {
            throw UserRefused::hasJoined();
        }
    }

    /**
     * Asserts that this is another user than the owner.
     */
    private function assertIsNot(self $owner): void
    {
        if ($owner->is($this)) {
            throw UserRefused::isYourself();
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
     * The users who own the journal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function owners(Builder $query): void
    {
        $query->where('is_owner', true);
    }

    /**
     * The owner who was there first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function firstOwner(Builder $query): void
    {
        $query->where('is_owner', true)->oldest()->oldest('id')->limit(1);
    }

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
