<?php

declare(strict_types=1);

namespace App\Access\Models;

use App\Access\Models\Concerns\Api\UserRelationApi;
use App\Access\Policies\UserAccountPolicy;
use App\Actors\Concerns\HasDefaultInbox;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\RecipientActor;
use App\Actors\PresenceWindow;
use App\Agents\Models\ActivityEntry;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use Domain\Scripts\Models\ScriptEditorBinding;
use App\Sessions\Models\UserPresence;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\ParticipatesInMessages;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\HasUlidKey;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
    use InsertsAbsentRecords;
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
     * The installation's owner account, made the first time; none when an account of the email is already there, which
     * the caller reads by its email.
     *
     * @return Option<self>
     */
    public static function createForInstallation(string $name, string $email, string $password): Option
    {
        $owner = self::unsavedWith($name, $email, $password);

        if (! $owner->insertIfAbsent()) {
            return None::create();
        }

        return new Some($owner);
    }

    public static function createForFactoryReset(
        string $id,
        string $name,
        string $email,
        string $passwordHash,
        CarbonImmutable|null $verifiedAt,
    ): void {
        $user = self::unsavedWith($name, $email, $passwordHash);
        $user->id = $id;
        $user->email_verified_at = $verifiedAt;
        $user->insertIfAbsent();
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
     * The script editor bindings of the record.
     *
     * @return HasMany<ScriptEditorBinding, $this>
     */
    public function scriptEditorBindings(): HasMany
    {
        return $this->hasMany(ScriptEditorBinding::class, 'owner_id');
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
