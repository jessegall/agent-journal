<?php

declare(strict_types=1);

namespace App\Access\Models;

use App\Actors\Concerns\HasDefaultInbox;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\RecipientActor;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Models\InboxMember;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\ParticipatesInMessages;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use App\Support\Eloquent\JournalBuilder;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Override;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property CarbonImmutable|null $disabled_at
 * @property string|null $default_inbox_id
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, InboxMember> $inboxMemberships
 * @property-read int|null $inbox_memberships_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, Passkey> $passkeys
 * @property-read int|null $passkeys_count
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 *
 * @method static JournalBuilder<self> query()
 */
#[UseFactory(UserFactory::class)]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements
    Assignee,
    DefaultInboxHolder,
    LockingModel,
    MessageReceiver,
    MessageSender,
    MustVerifyEmail,
    PasskeyUser,
    RecipientActor
{
    use BuildsJournalQueries;
    use HasDefaultInbox;

    /**
     * @use HasFactory<UserFactory>
     */
    use HasFactory;

    use HasUlidKey;
    use InsertsAbsentRecords;
    use Linkable;
    use Notifiable;
    use ParticipatesInMessages;
    use PasskeyAuthenticatable;
    use TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new user with a name, an email and a password the hashed cast hashes.
     */
    public static function create(string $name, string $email, string $password): self
    {
        $user = self::unsavedWith($name, $email, $password);
        $user->save();

        return $user;
    }

    /**
     * The installation's owner account, made the first time and found by its email after that.
     */
    public static function createForInstallation(string $name, string $email, string $password): self
    {
        $owner = self::unsavedWith($name, $email, $password);

        // The inserted row is returned as it is, so its caller sees wasRecentlyCreated; an owner already there is read.
        if ($owner->insertIfAbsent()) {
            return $owner;
        }

        return self::findWithEmail($email);
    }

    // ----------[ Mutations ]----------

    /**
     * Disables the account: it is never admitted again until it is enabled.
     */
    public function disable(CarbonImmutable $at): void
    {
        $this->disabled_at = $at;
        $this->save();
    }

    /**
     * The user may sign in again.
     */
    public function enable(): void
    {
        $this->disabled_at = null;
        $this->save();
    }

    /**
     * Stores a new password; the hashed cast hashes it.
     */
    public function changePassword(string $password): void
    {
        $this->password = $password;
        $this->save();
    }

    // ----------[ Predicates ]----------

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    // ----------[ Transformers ]----------

    public function assigneeIdentity(): AssigneeIdentity
    {
        return AssigneeIdentity::of($this);
    }

    // ----------[ Answers ]----------

    public function actorType(): string
    {
        return self::storedType();
    }

    public function actorId(): string
    {
        return $this->id;
    }

    // ----------[ Queries ]----------

    /**
     * A user with its name, email and password, not saved yet.
     */
    private static function unsavedWith(string $name, string $email, string $password): self
    {
        $user = new self();
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;

        return $user;
    }

    #[Override]
    public static function storedType(): string
    {
        return 'user';
    }

    /**
     * The id of the user with this email address, the journal's owner; none when no such user exists yet.
     */
    public static function resolveOwnerIdFor(string $email): string|null
    {
        $id = self::query()->withEmail($email)->value('id');

        if (is_string($id)) {
            return $id;
        }

        return null;
    }

    /**
     * Every user's name and email: the personal values a recording made on this journal must never hold.
     *
     * @return list<string>
     */
    public static function resolvePersonalValues(): array
    {
        $users = self::query()->get(['name', 'email']);

        $values = $users->map(fn (self $user) => [
            $user->name,
            $user->email,
        ]);

        return array_merge(...$values->all());
    }

    /**
     * The user with this email; a missing one fails the read.
     */
    public static function findWithEmail(string $email): self
    {
        return self::query()->withEmail($email)->sole();
    }

    /**
     * The ids of the users not disabled, by name, at most this many.
     *
     * @return list<string>
     */
    public static function resolveEnabledIds(int $limit): array
    {
        $userIds = self::query()
            ->enabled()
            ->byName()
            ->limit($limit)
            ->pluck('id')
            ->all();

        $ids = array_map(strval(...), $userIds);

        return array_values($ids);
    }

    /**
     * Whether a user of the id exists and is not disabled.
     */
    public static function isEnabledUser(string $id): bool
    {
        return self::query()->whereKey($id)->enabled()->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * The user of that email address.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withEmail(Builder $query, string $email): void
    {
        $query->where('email', $email);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->whereNull('disabled_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderBy('name');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byId(Builder $query): void
    {
        $query->orderBy('id');
    }
}
