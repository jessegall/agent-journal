<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Models;

use App\Deprecated\Access\Models\Concerns\Api\UserRelationApi;
use App\Deprecated\Access\Policies\UserAccountPolicy;
use App\Deprecated\Actors\Concerns\HasDefaultInbox;
use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Deprecated\Actors\Contracts\RecipientActor;
use App\Deprecated\Actors\PresenceWindow;
use App\Agents\Models\ActivityEntry;
use App\Deprecated\Assignments\Contracts\Assignee;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Sessions\Models\UserPresence;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Concerns\ParticipatesInMessages;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\Fortify;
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
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $default_inbox_id
 * @property bool $is_setup_owner
 * @property-read Collection<int, ActivityEntry> $activityEntries
 * @property-read int|null $activity_entries_count
 * @property-read Inbox|null $defaultInbox
 * @property-read string $first_name
 * @property-read Collection<int, InboxMember> $inboxMemberships
 * @property-read int|null $inbox_memberships_count
 * @property-read Collection<int, Message> $inboxMessages
 * @property-read int|null $inbox_messages_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, Passkey> $passkeys
 * @property-read int|null $passkeys_count
 * @property-read UserPresence|null $presence
 * @property-read string $two_factor_key
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserAccountPolicy::class)]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements
    Assignee,
    DefaultInboxHolder,
    LockingModel,
    MessageReceiver,
    MessageSender,
    MustVerifyEmail,
    PasskeyUser,
    RecipientActor,
    RootModel
{
    use BuildsJournalQueries;
    use HasDefaultInbox;

    /**
     * @use HasFactory<UserFactory>
     */
    use HasFactory;

    use HasUlidKey;
    use Linkable;
    use Notifiable;
    use ParticipatesInMessages;
    use PasskeyAuthenticatable;
    use TwoFactorAuthenticatable;
    use UserRelationApi;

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
            'is_setup_owner' => 'boolean',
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
     * The owner account setup makes on a journal that configures no owner email. The caller has asked that the
     * journal has no account yet.
     */
    public static function createForSetup(string $name, string $email, string $password): self
    {
        return self::unsavedWith($name, $email, $password)->saveAsSetupOwner();
    }

    /**
     * Saves this new account marked as the owner setup made.
     */
    private function saveAsSetupOwner(): self
    {
        $this->is_setup_owner = true;
        $this->save();

        return $this;
    }

    /**
     * The installation's owner account. The caller has asked that no account of the email is there yet.
     */
    public static function createForInstallation(string $name, string $email, string $password): self
    {
        $owner = self::unsavedWith($name, $email, $password);

        $owner->save();

        return $owner;
    }

    public static function createForFactoryReset(
        string $id,
        string $name,
        string $email,
        string $passwordHash,
        CarbonImmutable|null $verifiedAt = null,
    ): self {
        $user = self::unsavedWith($name, $email, $passwordHash);
        $user->id = $id;
        $user->email_verified_at = $verifiedAt;
        $user->save();

        return $user;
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

    /**
     * Whether two-step sign-in has a key, made when it was turned on and kept until it is turned off.
     */
    public function hasTwoFactorKey(): bool
    {
        return $this->two_factor_secret !== null;
    }

    // ----------[ Getters ]----------

    public function assigneeIdentity(): AssigneeIdentity
    {
        return AssigneeIdentity::of($this);
    }

    public function actorType(): string
    {
        return self::storedType();
    }

    public function actorId(): string
    {
        return $this->id;
    }

    /**
     * The name the actor is shown by: its own name.
     */
    #[Override]
    public function displayName(): string
    {
        return $this->name;
    }

    // ----------[ Accessors ]----------

    /**
     * The first word of the name, which setup greets the owner by.
     *
     * @return Attribute<string, never>
     */
    protected function firstName(): Attribute
    {
        return Accessor::get(fn () => Str::before($this->name, ' '));
    }

    /**
     * The key of two-step sign-in an authenticator app takes when it cannot scan the code.
     *
     * @return Attribute<string, never>
     */
    protected function twoFactorKey(): Attribute
    {
        return Accessor::get(fn () => Fortify::currentEncrypter()->decrypt((string) $this->two_factor_secret));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasOne<UserPresence, $this>
     */
    public function presence(): HasOne
    {
        return $this->hasOne(UserPresence::class);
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

    // ----------[ Scopes ]----------

    /**
     * The user of that email address.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function presentAt(Builder $query, CarbonImmutable $observedAt, PresenceWindow $window): void
    {
        $query->whereHas('presence', static fn (Builder $presence) => $presence->freshAt($observedAt, $window));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
    #[Scope, ResolverNarrowing]
    protected function inIdOrder(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * The account made first: ids grow with time, so it holds the smallest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function firstMade(Builder $query): void
    {
        $query->orderBy('id')->limit(1);
    }

    /**
     * The owner account setup made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function setupOwner(Builder $query): void
    {
        $query->where('is_setup_owner', true);
    }

    /**
     * The default inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function defaultInbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'default_inbox_id');
    }

    /**
     * What the user did, as entries of its activity, stored under its actor type.
     *
     * @return HasMany<ActivityEntry, $this>
     */
    public function activityEntries(): HasMany
    {
        return $this->hasMany(ActivityEntry::class, 'actor_id')->where('actor_type', self::storedType());
    }
}
