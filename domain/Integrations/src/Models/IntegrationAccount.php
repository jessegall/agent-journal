<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\Models;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Integrations\Contracts\ConnectedService;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\IntegrationAccountActionsData;
use Domain\Integrations\Data\IntegrationAccountListItemData;
use Domain\Integrations\Data\IntegrationAccountReaderData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\SetUpdateUseData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dto\IntegrationIdentity;
use Domain\Integrations\Dto\KeyDetails;
use Domain\Integrations\Dto\KeyEnd;
use Domain\Integrations\Dto\SealedGitServer;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Events\ConnectCodeRenewed;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationAccountRenamed;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Events\IntegrationAccountReviewed;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Events\IntegrationIconNoted;
use Domain\Integrations\Events\IntegrationKeyEndNoted;
use Domain\Integrations\Events\IntegrationSignInRestored;
use Domain\Integrations\Events\UpdateUseChosen;
use Domain\Integrations\Events\UpdateUseRequested;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\Concerns\Api\IntegrationAccountRelationApi;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Support\ConnectedGitServer;
use Domain\Integrations\Support\InstallationAddress;
use Domain\Integrations\Support\ShippedService;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Uri;
use Override;

/**
 * An actor's account with an outside service: it waits for its token behind a one-time code, then holds the service's
 * login and the reference of the sealed token. The root of the Integrations domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $provider
 * @property IntegrationAccountStatus $status
 * @property ClearableOption<string> $code_digest
 * @property Carbon $code_expires_at
 * @property ClearableOption<string> $login
 * @property ClearableOption<string> $remote_id
 * @property ClearableOption<string> $secret_reference
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $connection_hash
 * @property ClearableOption<string> $reads_hash
 * @property string $owner_actor_id
 * @property ClearableOption<string> $name
 * @property ClearableOption<string> $sign_in_refused_at
 * @property ClearableOption<string> $key_token
 * @property ChatAccountAccess $new_chats
 * @property ClearableOption<string> $server
 * @property UpdateUse $update_use
 * @property ClearableOption<string> $key_ends_on
 * @property ClearableOption<string> $key_end_noted_for
 * @property ClearableOption<KeyScope> $key_scope
 * @property ClearableOption<string> $service_icon_id
 * @property ClearableOption<string> $icon_sought_at
 * @property string|null $renewing_reference
 * @property string|null $renewing_until
 * @property-read Option<string> $connect_command
 * @property-read DescribedService|null $describedService
 * @property-read Collection<int, RepositoryImport> $imports
 * @property-read int|null $imports_count
 * @property-read Collection<int, RepositoryImport> $newestImports
 * @property-read int|null $newest_imports_count
 * @property-read Models\Actor $ownerActor
 * @property-read string $recipient_name
 * @property-read ServiceIcon|null $serviceIcon
 * @property-read string $service_name
 *
 * @method static \App\Engine\Domains\ModelQuery<static> approvedFor(\Domain\Integrations\Data\IntegrationManifestData $service)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingIcon()
 * @method static \App\Engine\Domains\ModelQuery<static> connectedToGithub(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOwners(list<string> $ownerIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOwnersOrIds(list<string> $ownerIds, list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(string $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> loadingDescribedService()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onGitServers()
 * @method static \App\Engine\Domains\ModelQuery<static> onServer(string $server)
 * @method static \App\Engine\Domains\ModelQuery<static> onServerAs(string $server, string $username)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> renewableOf(string $reference)
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> whereUpdateUse(\Domain\Integrations\Enums\UpdateUse $use)
 * @method static \App\Engine\Domains\ModelQuery<static> withKeyEndingBy(\Illuminate\Support\Carbon $day)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Integrations\Enums\IntegrationAccountStatus $status)
 *
 * @mixin \Eloquent
 */
#[Searchable('login')]
#[SequenceNumber('number')]
#[Table('integration_accounts')]
#[ReloadSignal(IntegrationAccountEvent::class)]
#[FoundAs(Icon::Connections, 'integrations.search.account')]
#[Mentionable(['connection', 'integration'], ['number' => ColumnMatch::Number])]
#[WrittenBy]
final class IntegrationAccount extends RootModel implements
    ActionableRecord,
    ListedRecord,
    PrivateRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use HoldsOneTimeCode;
    use IntegrationAccountRelationApi;
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'login';

    private const int CODE_MINUTES = 10;

    /**
     * The most seconds one caller holds the renewal of a sign-in, so a lost worker frees it.
     */
    private const int RENEWAL_SECONDS_LIMIT = 30;

    /**
     * The unique key that keeps one account per actor and service, of every service but GitHub.
     */
    private const string ONE_PER_SERVICE = 'integration_accounts_actor_id_provider_unique';

    /**
     * What the key of a described service starts with; the id of its account follows.
     */
    private const string DESCRIBED = 'i:';

    /**
     * The word in the address of a Sentry, which is drawn with its own mark.
     */
    private const string SENTRY_WORD = 'sentry';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => IntegrationAccountStatus::Waiting,
        'new_chats' => ChatAccountAccess::NeedsApproval,
        'update_use' => UpdateUse::NotRequested,
    ];

    /**
     * @column key_scope \App\Engine\Options\ClearableOption<\Domain\Integrations\Enums\KeyScope>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => IntegrationAccountStatus::class,
            'new_chats' => ChatAccountAccess::class,
            'update_use' => UpdateUse::class,
            'code_expires_at' => 'datetime',
            'code_digest' => ClearableOption::class,
            'login' => ClearableOption::class,
            'server' => ClearableOption::class,
            'remote_id' => ClearableOption::class,
            'secret_reference' => ClearableOption::class,
            'connection_hash' => ClearableOption::class,
            'reads_hash' => ClearableOption::class,
            'name' => ClearableOption::class,
            'key_token' => ClearableOption::class,
            'sign_in_refused_at' => ClearableOption::class,
            'key_ends_on' => ClearableOption::class,
            'key_end_noted_for' => ClearableOption::class,
            'key_scope' => ClearableOption::asCast(KeyScope::class),
            'service_icon_id' => ClearableOption::class,
            'icon_sought_at' => ClearableOption::class,
        ];
    }

    // ----------[ Accessors ]----------

    /**
     * The service's name as a user reads it; its key when no checked file offers it now.
     *
     * @return Attribute<string, never>
     */
    protected function serviceName(): Attribute
    {
        return Attribute::get($this->nameOfService(...));
    }

    /**
     * The name of who the account is for: the actor whose access it gives.
     *
     * @return Attribute<string, never>
     */
    protected function recipientName(): Attribute
    {
        return Attribute::get($this->nameOfRecipient(...));
    }

    /**
     * The curl line that runs the connect script of the account's code.
     *
     * @return Attribute<Option<string>, never>
     */
    protected function connectCommand(): Attribute
    {
        return Attribute::get($this->connectLine(...));
    }

    // ----------[ Constructors ]----------

    /**
     * A waiting account of the service with the next account number, a one-time code valid for ten minutes, the
     * fingerprint of what the service's file lets it connect to, and the name its owner gives it.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $name
     * @param  IntegrationManifestData  $service
     * @return self
     */
    public static function create(Actor $actor, Option $name, IntegrationManifestData $service): self
    {
        $account = new self();

        $account->id = $account->newUniqueId();

        $account->setActor($actor);

        $account->setOwnerActor($actor);

        $account->provider = $service->key;
        $account->connection_hash = $service->connectionHash();

        $account->new_chats = ChatAccountAccess::Chosen;

        $account->giveNewCode();

        foreach ($name as $given) {
            $account->name = $given;
        }

        $account->saveUnlessTaken($service);

        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    /**
     * A connected account of a service the actor described and reviewed, with the reference of its sealed sign-in. Made
     * only by that service.
     */
    public static function createDescribed(Actor $actor, SealedIntegration $sealed): self
    {
        $service = $sealed->service;
        $account = new self();

        $account->id = $service->accountId;

        $account->setActor($actor);

        $account->setOwnerActor($actor);

        $account->provider = self::describedProviderOf($service->accountId);
        $account->status = IntegrationAccountStatus::Connected;
        $account->code_expires_at = now();
        $account->name = $service->name;

        foreach ($sealed->signInReference as $reference) {
            $account->secret_reference = $reference;
        }

        foreach ($sealed->keyToken as $token) {
            $account->key_token = $token;
        }

        $account->save();

        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    /**
     * A connected account of the actor at a Git server. A new chat reaches only the repository of its project with it.
     */
    public static function createOnServer(Actor $actor, SealedGitServer $sealed): self
    {
        $account = new self();

        $account->setActor($actor);

        $account->setOwnerActor($actor);

        $account->server = $sealed->server;
        $account->login = $sealed->username;
        $account->secret_reference = $sealed->reference;
        $account->provider = $sealed->provider;
        $account->status = IntegrationAccountStatus::Connected;
        $account->new_chats = ChatAccountAccess::Chosen;
        $account->code_expires_at = now();

        $account->takeKeyDetails($sealed->details);

        $account->save();

        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the sealed copy of a new key in the place of the one it held, and gives back the reference it no longer
     * uses. The account is from then on of the service the key was tried at.
     */
    public function takeKeyOf(SealedGitServer $sealed): string
    {
        $previous = $this->secret_reference->getOrThrow(IntegrationAccountRefused::notConnected($this->number));

        $this->provider = $sealed->provider;
        $this->secret_reference = $sealed->reference;

        $this->takeKeyDetails($sealed->details);

        $this->save();

        $this->raise(new IntegrationAccountRenewed($this->id, $this->number, $this->actor_id));

        return $previous;
    }

    /**
     * Takes the renewal of the sign-in the reference names, unless another caller holds it; whether it is taken now.
     */
    public function claimRenewal(string $reference): bool
    {
        $until = CarbonImmutable::now()->addSeconds(self::RENEWAL_SECONDS_LIMIT);

        return self::query()->whereKey($this->id)->renewableOf($reference)->toBase()
            ->update([
                'renewing_reference' => $reference,
                'renewing_until' => $until,
            ]) === 1;
    }

    /**
     * Gives the renewal of the sign-in the reference names free again.
     */
    public function releaseRenewal(string $reference): void
    {
        self::query()->whereKey($this->id)->where('renewing_reference', $reference)->toBase()
            ->update([
                'renewing_reference' => null,
                'renewing_until' => null,
            ]);
    }

    /**
     * Keeps that its user is notified of the day its key ends; answers whether that was not done for this day yet.
     */
    public function noteKeyEnd(): bool
    {
        if ($this->key_ends_on->isEmpty() || $this->key_end_noted_for->isSameAs($this->key_ends_on)) {
            return false;
        }

        $this->key_end_noted_for = $this->key_ends_on->get();

        $this->save();

        $this->raise(new IntegrationKeyEndNoted($this->id, $this->number, $this->actor_id));

        return true;
    }

    /**
     * Takes over the name and the sign-in of the service its owner reviewed anew, and gives back the reference it no
     * longer uses.
     *
     * @param  SealedIntegration  $sealed
     * @return Option<string>
     */
    public function signInTo(SealedIntegration $sealed): Option
    {
        $this->name = $sealed->service->name;

        $unused = $this->replaceSignIn($sealed);

        $this->save();

        $this->raise(new IntegrationAccountReviewed($this->id, $this->number, $this->actor_id));

        return $unused;
    }

    /**
     * Gives the account another name; only the owner may.
     */
    public function rename(RenameIntegrationAccountData $data, Actor $actor): void
    {
        $this->assertHeldBy($this->owner_actor_id, $actor);

        $this->fillFromData($data);

        $this->save();

        $this->raise(new IntegrationAccountRenamed($this->id, $this->number, $this->actor_id));
    }

    /**
     * Puts a renewed sign-in in the place of the one it was renewed from; refused when the account holds another by now.
     */
    public function renewSignIn(RenewSignInData $data): void
    {
        $this->assertHoldsSignIn($data->previousReference);

        $wasRefused = $this->sign_in_refused_at->isDefined();

        $this->secret_reference = $data->reference;

        $this->sign_in_refused_at->clear();

        $this->pointAtKey($data->keyToken);

        $this->save();

        $this->raise(new IntegrationAccountRenewed($this->id, $this->number, $this->actor_id));

        // A renewal changes nothing an agent may do, unless the account can be used again by it.
        if ($wasRefused) {
            $this->raise(new IntegrationSignInRestored($this->id, $this->number, $this->actor_id));
        }
    }

    /**
     * Keeps the icon of its service, or that none was found, and when that was.
     *
     * @param  Option<ServiceIcon>  $icon
     */
    public function noteIcon(Option $icon = new None()): void
    {
        $this->service_icon_id = $icon->map(static fn (ServiceIcon $kept): string => $kept->id);
        $this->icon_sought_at = now();

        $isChanged = $this->isDirty('service_icon_id');

        $this->save();

        if ($isChanged) {
            $this->raise(new IntegrationIconNoted($this->id, $this->number, $this->actor_id));
        }
    }

    /**
     * Has the icon of its service looked up again, as its address may be another one now.
     */
    public function seekIconAgain(): void
    {
        $this->icon_sought_at->clear();

        $this->save();
    }

    /**
     * Has the icon of every account's service looked up again.
     */
    public static function seekEveryIconAgain(): void
    {
        self::query()->whereNotNull('icon_sought_at')->toBase()->update(['icon_sought_at' => null]);
    }

    /**
     * Keeps since when the service turns the saved sign-in down, until a call goes well again.
     */
    public function noteSignInOf(CreateIntegrationCallData $call): void
    {
        $isRefused = $this->sign_in_refused_at->isDefined();

        if ($call->isSignInRefused === $isRefused || ! $call->provesSignIn()) {
            return;
        }

        if ($isRefused) {
            $this->sign_in_refused_at->clear();
        } else {
            $this->sign_in_refused_at = now();
        }

        $this->save();

        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Gives the account a new one-time code when it still waits and the code it had ran out; nothing otherwise.
     */
    public function renewConnectCode(): void
    {
        if ($this->status->isNot(IntegrationAccountStatus::Waiting) || $this->isWaitingOnCode()) {
            return;
        }

        $this->giveNewCode();

        $this->save();

        $this->raise(new ConnectCodeRenewed($this->id, $this->number, $this->actor_id));
    }

    /**
     * Connects the account with the identity of its token and the reference of the sealed token, and spends its code; who
     * gave the token manages the account from then on, when that is known. Connecting it approves the reads the service
     * declares now, and is refused when a page showed other ones.
     *
     * @param  UpdateIntegrationAccountData  $data
     * @param  SealedIntegrationToken  $sealed
     * @param  Option<Actor>  $owner
     */
    public function updateWith(
        UpdateIntegrationAccountData $data,
        SealedIntegrationToken $sealed,
        Option $owner = new None(),
    ): void {
        $this->assertAcceptsCode($data->code);

        foreach ($owner as $actor) {
            $this->setOwnerActor($actor);
        }

        $this->status = IntegrationAccountStatus::Connected;
        $this->login = $sealed->identity->login;
        $this->remote_id = $sealed->identity->remoteId;
        $this->secret_reference = $sealed->reference;
        $this->update_use = UpdateUse::NotRequested;

        $this->takeKeyDetails($sealed->details);

        $this->code_digest->clear();

        foreach ($data->approvedReads() as $approval) {
            $this->assertCurrentReads($approval);
        }

        $this->reads_hash = $this->service()->readsHash();

        $this->save();

        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Puts the fresh token's sealed copy in the place of the token it held, approves the account's reads with it, and
     * gives back the reference of the token it held before.
     */
    public function renew(RenewIntegrationAccountData $data, SealedIntegrationToken $sealed): string
    {
        $this->assertTakesToken($data);
        $this->assertSameIdentity($sealed->identity);

        $previous = $this->secret_reference->getOrThrow(IntegrationAccountRefused::notConnected($this->number));

        $this->login = $sealed->identity->login;
        $this->secret_reference = $sealed->reference;
        $this->reads_hash = $data->approval;

        $this->takeKeyDetails($sealed->details);

        $this->save();

        $this->raise(new IntegrationAccountRenewed($this->id, $this->number, $this->actor_id));

        return $previous;
    }

    /**
     * Deletes the account of its owner.
     */
    public function deleteFor(Actor $actor): void
    {
        $this->assertHeldBy($this->owner_actor_id, $actor);

        $this->delete();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new IntegrationAccountDeleted($this->id, $this->number, $this->actor_id));

        return $deleted;
    }

    /**
     * Has only the agents of the chat use a new account, each change after its user allowed it.
     */
    public function startIn(string $inboxId): void
    {
        $this->new_chats = ChatAccountAccess::Off;

        $this->save();

        ChatAccount::create($this, $inboxId, ChatAccountAccess::NeedsApproval);

        $this->noteChatChange();
    }

    /**
     * Lets the agents of the chat use only the repositories on its list; refused to anyone but its user.
     */
    public function limitIn(string $inboxId, Actor $user): ChatAccount
    {
        $this->assertUsedBy($user);

        return $this->setIn($inboxId, ChatAccountAccess::Chosen);
    }

    /**
     * Sets what the agents of the chat may do with the account, as its user chose.
     */
    public function setIn(string $inboxId, ChatAccountAccess $access): ChatAccount
    {
        $set = ChatAccount::create($this, $inboxId, $access);

        $this->noteChatChange();

        return $set;
    }

    /**
     * Sets what the account is in a chat that starts from now on. In the chats that follow it until now, and that have
     * nothing of their own, it stays what it is.
     *
     * @param  Actor  $actor
     * @param  ChatAccountAccess  $access
     * @param  list<string>  $followingIds
     */
    public function setInNewChats(Actor $actor, ChatAccountAccess $access, array $followingIds): void
    {
        $this->assertUsedBy($actor);

        throw_unless(in_array($access, $this->chatAccesses(), true), IntegrationAccountRefused::unavailable());

        ChatAccount::createUnchosen($this, $followingIds);

        $this->new_chats = $access;

        $this->save();

        $this->noteChatChange();
    }

    /**
     * Has its user choose whether updates of the journal may use it; an earlier choice stays.
     */
    public function requestUpdateUse(): void
    {
        if ($this->update_use->isNot(UpdateUse::NotRequested)) {
            return;
        }

        $this->update_use = UpdateUse::Requested;

        $this->save();

        $this->raise(new UpdateUseRequested($this->id, $this->number, $this->actor_id));
    }

    /**
     * Sets whether updates of the journal may use it; refused while its user has nothing to choose.
     */
    public function setUpdateUse(Actor $actor, SetUpdateUseData $data): void
    {
        $this->assertUsedBy($actor);

        throw_if($this->update_use->is(UpdateUse::NotRequested), IntegrationAccountRefused::unavailable());

        $this->update_use = $data->use;

        $this->save();

        $this->raise(new UpdateUseChosen($this->id, $this->number, $this->actor_id));
    }

    /**
     * Notifies every page that shows the account that what it is in a chat changed.
     */
    public function noteChatChange(): void
    {
        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Has each request wait for the owner again in every chat where agents did everything at once.
     */
    public function endOutrightUse(): void
    {
        ChatAccount::query()->forAccount($this->id)->setTo(ChatAccountAccess::AtOnce)->update([
            'access' => ChatAccountAccess::NeedsApproval,
        ]);

        if ($this->new_chats->is(ChatAccountAccess::AtOnce)) {
            $this->new_chats = ChatAccountAccess::NeedsApproval;

            $this->save();
        }

        $this->noteChatChange();
    }

    // ----------[ Relations ]----------

    /**
     * The repository imports made with this account.
     *
     * @return HasMany<RepositoryImport, $this>
     */
    public function imports(): HasMany
    {
        return $this->hasMany(RepositoryImport::class, 'account_id');
    }

    /**
     * The imports of the account, the newest first.
     *
     * @return HasMany<RepositoryImport, $this>
     */
    public function newestImports(): HasMany
    {
        return $this->imports()->newestNumberFirst();
    }

    /**
     * The newest imports of the account, as many as the limit.
     *
     * @param  int  $limit
     * @return HasMany<RepositoryImport, $this>
     */
    public function recentImports(int $limit): HasMany
    {
        return $this->newestImports()->limit($limit);
    }

    /**
     * The service its owner described that signs in with this account, when it is of one.
     *
     * @return HasOne<DescribedService, $this>
     */
    public function describedService(): HasOne
    {
        return $this->hasOne(DescribedService::class, 'account_id')->chaperone('account');
    }

    /**
     * The icon of its service.
     *
     * @return BelongsTo<ServiceIcon, $this>
     */
    public function serviceIcon(): BelongsTo
    {
        return $this->belongsTo(ServiceIcon::class);
    }

    /**
     * The owner actor of the integration account.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function ownerActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the account is off in a chat of its owner: by what is set there, or by what it is in new chats.
     */
    public function isOffIn(string $inboxId): bool
    {
        return ChatAccount::query()->forAccount($this->id)->forChat($inboxId)->option()
            ->map(static fn (ChatAccount $set): ChatAccountAccess => $set->access)
            ->getOrElse($this->new_chats)
            ->is(ChatAccountAccess::Off);
    }

    /**
     * Whether the owner may put a new token in the place of the saved one: the account is connected and its reads are
     * approved, or wait for that.
     */
    public function takesNewToken(): bool
    {
        return $this->readiness()->isOneOf(IntegrationReadiness::ApprovalNeeded, IntegrationReadiness::Ready);
    }

    /**
     * Whether the actor manages the account, and so may change and remove it.
     */
    public function isOwnedBy(Actor $actor): bool
    {
        return $this->owner_actor_id === $actor->actorId();
    }

    /**
     * Whether somebody is connecting the account right now: its one-time code can still be used.
     */
    public function isSigningIn(): bool
    {
        return $this->isWaitingOnCode();
    }

    /**
     * Whether the account's service lets a user connect it with the line that runs the service's command line tool.
     */
    public function allowsCommandLine(): bool
    {
        return $this->approvedService()->filter(self::hasCommandLine(...))->isDefined();
    }

    /**
     * Whether it is an account of GitHub.
     */
    public function isOfGithub(): bool
    {
        return $this->provider === IntegrationManifestData::GITHUB;
    }

    /**
     * Whether agents can work with the account in a chat: one with repositories, or one of a described service.
     */
    public function isForAgents(): bool
    {
        return $this->keepsRepositories() || $this->describedService !== null;
    }

    /**
     * Whether its service keeps repositories: GitHub, or a Git server.
     */
    public function keepsRepositories(): bool
    {
        return $this->isOfGithub() || $this->server->isDefined();
    }

    /**
     * Whether Git can sign in with the account.
     */
    public function givesGitAccess(): bool
    {
        return $this->canClone() || $this->isConnected() && $this->server->isDefined();
    }

    /**
     * Whether a repository can be made with the account: Git signs in with it, and its key is not known to reach less
     * far.
     */
    public function canPublish(): bool
    {
        return $this->givesGitAccess()
            && Option::fromOption($this->key_scope)
                ->filter(static fn (KeyScope $scope): bool => $scope->isOneOf(KeyScope::Read, KeyScope::Push))
                ->isEmpty();
    }

    /**
     * Whether the account can give Git access for GitHub projects: connected under a file that still grants it.
     */
    public function canClone(): bool
    {
        return $this->isConnected() && $this->approvedService()->isDefined();
    }

    /**
     * Whether the repository is on the server the account signs in to, which alone gets its key.
     */
    public function isOnServerOf(RepositoryAddress $address): bool
    {
        return $this->keepsRepositories() && $address->host === $this->repositoryHost();
    }

    /**
     * Whether the word is a part of the address of its service, such as sentry in mcp.sentry.dev.
     */
    public function isAtAddressWith(string $word): bool
    {
        $host = (string) parse_url($this->actionAddress(), PHP_URL_HOST);

        return in_array(mb_strtolower($word), explode('.', mb_strtolower($host)), true);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'integrations.show', $this->title());
    }

    /**
     * The account, to seal a token for; refused unless it waits for the code given.
     */
    public function acceptingCode(UpdateIntegrationAccountData $data): self
    {
        $this->assertAcceptsCode($data->code);

        return $this;
    }

    /**
     * The service whose reads the user approves with a new token; refused unless the account still holds the reads the
     * page showed.
     */
    public function takingToken(RenewIntegrationAccountData $data): IntegrationManifestData
    {
        $this->assertTakesToken($data);

        return $this->service();
    }

    /**
     * The name a fresh token is sealed under; refused when the token belongs to another identity than the account's.
     */
    public function secretOwnerFor(IntegrationIdentity $identity): string
    {
        $this->assertSameIdentity($identity);

        return $this->secretOwner();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): IntegrationAccountResource
    {
        return IntegrationAccountResource::from($this);
    }

    /**
     * The name that binds the account's sealed token to its actor and service.
     */
    public function secretOwner(): string
    {
        return self::secretOwnerOf($this->actor_id, $this->provider);
    }

    /**
     * The name a key of the actor for the service is sealed under.
     */
    public static function secretOwnerOf(string $actorId, string $provider): string
    {
        return "{$actorId}|{$provider}";
    }

    /**
     * The name the sign-in of a described service is sealed under before its account is made.
     */
    public static function describedSecretOwner(string $actorId, string $accountId): string
    {
        return self::secretOwnerOf($actorId, self::describedProviderOf($accountId));
    }

    /**
     * The service the account was connected under, as its checked file offers it now; none when the file is gone or
     * now connects somewhere else, and for a service its owner described, which has no file.
     *
     * @return Option<IntegrationManifestData>
     */
    public function approvedService(): Option
    {
        $services = Container::getInstance()->make(IntegrationRegistry::class);

        return $services->find($this->provider)->filter($this->isGrantedFor(...));
    }

    /**
     * The service the account was connected under; refused when its file no longer grants it.
     */
    public function service(): IntegrationManifestData
    {
        return $this->approvedService()->getOrThrow(IntegrationAccountRefused::unavailable());
    }

    /**
     * How far the account is from being read, the same on its page, in its list and for an agent.
     */
    public function readiness(): IntegrationReadiness
    {
        if ($this->sign_in_refused_at->isDefined()) {
            return IntegrationReadiness::SignInRefused;
        }

        return $this->connectedService()->readinessOf($this);
    }

    /**
     * How far the connected or waiting account is from being read under the service's file.
     */
    public function readinessUnder(IntegrationManifestData $service): IntegrationReadiness
    {
        if ($this->status->is(IntegrationAccountStatus::Waiting)) {
            return IntegrationReadiness::Waiting;
        }

        if (! $service->hasReads()) {
            return IntegrationReadiness::Connected;
        }

        $isApproved = $this->reads_hash->isSameAs(new Some($service->readsHash()));

        if ($isApproved) {
            return IntegrationReadiness::Ready;
        }

        return IntegrationReadiness::ApprovalNeeded;
    }

    /**
     * The address the actions of the account go to: that of its described service, or of the
     * one it is connected under. The name of its service stands in when neither is left.
     */
    public function actionAddress(): string
    {
        return Option::fromValue($this->describedService)
            ->map(static fn (DescribedService $service): string => $service->address())
            ->orElse($this->approvedService()->map(
                static fn (IntegrationManifestData $service): string => "https://{$service->host}",
            ))
            ->getOrElse($this->service_name);
    }

    /**
     * The name its owner gave the account; its service's name without one.
     */
    public function displayName(): string
    {
        return $this->name->getOrElse($this->service_name);
    }

    /**
     * What sets the account apart from others of its service: the name its owner gave it, or else its login; its service's
     * name before it is connected.
     */
    public function shortName(): string
    {
        return $this->name->getOrCall(fn (): string => $this->login->getOrElse($this->service_name));
    }

    /**
     * The account as a user names it: its own name or its service, and its login once connected.
     */
    public function title(): string
    {
        $values = ['service' => $this->displayName()];

        foreach ($this->login as $login) {
            return __('integrations.account.title_with_login', [
                ...$values,
                'login' => $login,
            ]);
        }

        return __('integrations.account.title', $values);
    }

    /**
     * The end of its key; none when its service names no day.
     *
     * @return Option<KeyEnd>
     */
    public function keyEnd(): Option
    {
        return Option::fromOption($this->key_ends_on)->map(KeyEnd::on(...));
    }

    /**
     * How far its key reaches and the day it ends, as a user reads it; none when its service says neither.
     *
     * @return Option<string>
     */
    public function keyLine(): Option
    {
        $scope = Option::fromOption($this->key_scope)->map(static fn (KeyScope $known): string => $known->label());
        $end = $this->keyEnd()->map(static fn (KeyEnd $known): string => $known->line());
        $parts = [...$scope, ...$end];

        return Option::when($parts !== [], implode(' · ', $parts));
    }

    /**
     * The login the account is signed in with at its service; refused for an account that is not connected yet.
     */
    public function connectedLogin(): string
    {
        return $this->login->getOrThrow(IntegrationAccountRefused::notConnected($this->number));
    }

    /**
     * The mark of the account's service as its file offers it now; the plain connection mark when none does.
     */
    public function icon(): Icon
    {
        if ($this->server->isDefined()) {
            if ($this->provider === GitlabVersionControl::KEY) {
                return Icon::Gitlab;
            }

            return Icon::Branch;
        }

        if ($this->isAtAddressWith(self::SENTRY_WORD)) {
            return Icon::Sentry;
        }

        return $this->approvedService()->map(static fn (IntegrationManifestData $service): Icon => $service->icon())
            ->getOrElse(Icon::Connections);
    }

    /**
     * The address of the icon of its service, which the journal keeps itself; none for a service that is drawn with
     * the mark of its provider, or whose site shows none.
     *
     * @return Option<string>
     */
    public function image(): Option
    {
        if (! $this->icon()->isOneOf(Icon::Connections, Icon::Branch)) {
            return new None();
        }

        return $this->service_icon_id->map(route('integrations.icons.show', ?));
    }

    /**
     * The host its actions go to; none for a service that was never described.
     *
     * @return Option<string>
     */
    public function actionHost(): Option
    {
        if ($this->server->isDefined()) {
            return Option::fromOption($this->server);
        }

        return $this->findDescribedService()
            ->map(static fn (DescribedService $service): Uri => Uri::of($service->address()))
            ->flatMap(static fn (Uri $address): Option => Option::fromValue($address->host()));
    }

    /**
     * A line for each list the account's service shows on a page, each opening it.
     *
     * @return list<ReaderLineData>
     */
    public function listLines(): array
    {
        $service = $this->service();
        $lines = [];

        foreach ($service->pages->lists as $key) {
            $tool = $service->tool($key);

            $href = route('integrations.list', [
                'integration' => $this->id,
                'tool' => $key,
            ]);

            $lines[] = ReaderLineData::linkingTo($tool->label(), $tool->purpose, $href);
        }

        return $lines;
    }

    /**
     * Where its key is sealed; none for a service that takes none. An account with repositories that Git can no longer
     * sign in with is refused.
     *
     * @return Option<string>
     */
    public function keyReference(): Option
    {
        if ($this->keepsRepositories()) {
            $this->assertGivesGitAccess();
        }

        return Option::fromOption($this->secret_reference);
    }

    /**
     * What can be set for the account in a chat, the least first.
     *
     * @return list<ChatAccountAccess>
     */
    public function chatAccesses(): array
    {
        if ($this->keepsRepositories()) {
            return ChatAccountAccess::forRepositories();
        }

        return ChatAccountAccess::forActions();
    }

    /**
     * The servers its key may go to: that of its service, and for GitHub also the one with the repositories.
     *
     * @return list<string>
     */
    public function keyHosts(): array
    {
        if ($this->server->isDefined()) {
            return [$this->repositoryHost()];
        }

        $host = (string) parse_url($this->actionAddress(), PHP_URL_HOST);

        if ($this->provider === IntegrationManifestData::GITHUB) {
            return [$host, IntegrationManifestData::GIT_HOST];
        }

        return [$host];
    }

    /**
     * The account with its login and the line that connects it while it waits.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return IntegrationAccountReaderData::from($this);
    }

    /**
     * The account as an item of the integrations list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return IntegrationAccountListItemData::from($this);
    }

    /**
     * The integration account's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return IntegrationAccountActionsData::from($this);
    }

    /**
     * The server its repositories are on; refused for an account of a service without them.
     */
    public function repositoryHost(): string
    {
        if ($this->isOfGithub()) {
            return IntegrationManifestData::GIT_HOST;
        }

        return $this->server->getOrThrow(IntegrationAccountRefused::unavailable());
    }

    /**
     * The server its user may open repositories of; refused to anyone else, and while Git cannot sign in with it.
     */
    public function serverFor(Actor $user): string
    {
        $this->assertUsedBy($user);
        $this->assertGivesGitAccess();

        return $this->repositoryHost();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a second account of the service; any other fault of the database goes on as it is.
     */
    private static function assertNotTaken(
        IntegrationManifestData $service,
        UniqueConstraintViolationException $taken,
    ): void {
        if (str_contains($taken->getMessage(), self::ONE_PER_SERVICE)) {
            throw IntegrationAccountRefused::alreadyExists($service->name, $taken);
        }

        throw $taken;
    }

    /**
     * Refuses a code that is wrong, already used or past its time, or an account that is not waiting.
     */
    public function assertAcceptsCode(string $code): void
    {
        if ($this->isNotAcceptingCode($code)) {
            throw IntegrationAccountRefused::codeRefused();
        }
    }

    /**
     * Refuses an actor the account is not for, as if there is no such account.
     */
    public function assertUsedBy(Actor $actor): void
    {
        $this->assertHeldBy($this->actor_id, $actor);
    }

    /**
     * Refuses an account that is not connected yet.
     */
    public function assertConnected(): void
    {
        if ($this->status->isNot(IntegrationAccountStatus::Connected)) {
            throw IntegrationAccountRefused::notConnected($this->number);
        }
    }

    /**
     * Refuses an account that cannot give Git access for GitHub projects.
     */
    public function assertCanClone(): void
    {
        if (! $this->canClone()) {
            throw IntegrationAccountRefused::unavailable();
        }
    }

    /**
     * Refuses an account no repository can be made with.
     */
    public function assertPublishes(): void
    {
        throw_unless($this->canPublish(), IntegrationAccountRefused::unavailable());
    }

    /**
     * Refuses an account Git cannot sign in with.
     */
    public function assertGivesGitAccess(): void
    {
        throw_unless($this->givesGitAccess(), IntegrationAccountRefused::unavailable());
    }

    /**
     * Refuses an account whose reads cannot be read now, saying what to do about it.
     */
    public function assertReadable(): void
    {
        $readiness = $this->readiness();

        if ($readiness->isNot(IntegrationReadiness::Ready)) {
            throw IntegrationAccountRefused::notReady($readiness);
        }
    }

    /**
     * Refuses an approval made for other reads than the service declares now, or for reads the account no longer
     * holds as the page showed them.
     */
    public function assertTakesToken(RenewIntegrationAccountData $data): void
    {
        if (! $this->isTakingToken($data)) {
            throw IntegrationAccountRefused::approvalChanged();
        }
    }

    /**
     * Refuses an approval of other reads than the service's file declares now.
     */
    public function assertCurrentReads(string $approval): void
    {
        if ($this->service()->readsHash() !== $approval) {
            throw IntegrationAccountRefused::approvalChanged();
        }
    }

    /**
     * Refuses an identity at the service other than the one the account was connected with.
     */
    public function assertSameIdentity(IntegrationIdentity $identity): void
    {
        if (! $this->remote_id->isSameAs(Option::fromValue($identity->remoteId))) {
            throw IntegrationAccountRefused::wrongIdentity($this->service_name, $this->connectedLogin());
        }
    }

    /**
     * Refuses when the account signs in with another sign-in than the one the reference names.
     */
    private function assertHoldsSignIn(string $reference): void
    {
        if (! $this->secret_reference->isSameAs(new Some($reference))) {
            throw IntegrationAccountRefused::approvalChanged();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The key of the service the account with the id describes.
     */
    private static function describedProviderOf(string $accountId): string
    {
        return self::DESCRIBED.$accountId;
    }

    /**
     * Takes over the new sign-in, or drops the one there is when the service needs none any more; gives back the
     * reference that is no longer used.
     *
     * @param  SealedIntegration  $sealed
     * @return Option<string>
     */
    private function replaceSignIn(SealedIntegration $sealed): Option
    {
        if ($sealed->keepsSignIn()) {
            return new None();
        }

        $unused = Option::fromOption($this->secret_reference);

        $this->secret_reference->clear();
        $this->sign_in_refused_at->clear();

        $this->pointAtKey($sealed->keyToken);

        foreach ($sealed->signInReference as $reference) {
            $this->secret_reference = $reference;
        }

        return $unused;
    }

    /**
     * Keeps which saved key the sign-in points at; none when it holds its own.
     *
     * @param  Option<string>  $keyToken
     */
    private function pointAtKey(Option $keyToken): void
    {
        $this->key_token->clear();

        foreach ($keyToken as $token) {
            $this->key_token = $token;
        }
    }

    /**
     * Puts what is known of the new key in the place of what was known of the one before.
     */
    private function takeKeyDetails(KeyDetails $details): void
    {
        $this->key_ends_on->clear();
        $this->key_scope->clear();

        foreach ($details->endsOn as $day) {
            $this->key_ends_on = $day->toDateString();
        }

        foreach ($details->scope as $scope) {
            $this->key_scope = $scope;
        }
    }

    /**
     * Whether the account can be used: connected, with its key kept.
     */
    private function isConnected(): bool
    {
        return $this->status->is(IntegrationAccountStatus::Connected) && $this->secret_reference->isDefined();
    }

    /**
     * Whether the account takes the new token for the reads the page showed.
     */
    private function isTakingToken(RenewIntegrationAccountData $data): bool
    {
        return $this->takesNewToken()
            && $this->reads_hash->isSameAs($data->previous)
            && $this->service()->readsHash() === $data->approval;
    }

    /**
     * Saves the new account, refused when the actor already has one of a service it may have one of; the database's
     * unique key decides, so two requests at once still make one account.
     */
    private function saveUnlessTaken(IntegrationManifestData $service): void
    {
        try {
            $this->getConnection()->transaction(fn (): bool => $this->save());
        } catch (UniqueConstraintViolationException $taken) {
            self::assertNotTaken($service, $taken);
        }
    }

    /**
     * Whether the service's file grants what the account was connected to.
     */
    private function isGrantedFor(IntegrationManifestData $service): bool
    {
        return $this->connection_hash->isSameAs(Option::fromValue($service->connectionHash()));
    }

    /**
     * Whether the service signs in through its command line tool.
     */
    private static function hasCommandLine(IntegrationManifestData $service): bool
    {
        return $service->signIn->supportsCli;
    }

    /**
     * The name of the actor the account is for.
     */
    private function nameOfRecipient(): string
    {
        return Container::getInstance()->make(ActorNameReader::class)->nameOrGone($this->actor_id);
    }

    /**
     * The service's name, or its key when nothing offers it now.
     */
    private function nameOfService(): string
    {
        return $this->connectedService()->nameFor($this);
    }

    /**
     * The service the account is of: its Git server, the one its owner described with it, or else the one that ships
     * with the journal.
     */
    private function connectedService(): ConnectedService
    {
        if ($this->server->isDefined()) {
            return new ConnectedGitServer();
        }

        return $this->describedService ?? Container::getInstance()->make(ShippedService::class);
    }

    /**
     * A one-time code that is valid from now on.
     */
    private function giveNewCode(): void
    {
        $this->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();
        $this->code_digest = self::digestOf($this->codeValue());
    }

    /**
     * Whether the account still waits for its token and its code has not run out.
     */
    protected function isWaitingOnCode(): bool
    {
        return $this->status->is(IntegrationAccountStatus::Waiting) && $this->pendingCode()->isOpen();
    }

    /**
     * The line that fetches and runs the connect script, while the account waits for its code.
     *
     * @return Option<string>
     */
    private function connectLine(): Option
    {
        if (! $this->allowsCommandLine()) {
            return None::create();
        }

        return $this->oneTimeCode()->map(self::connectCommandFor(...));
    }

    /**
     * The line that connects the account with the script of the code, at the journal's public address.
     */
    private static function connectCommandFor(string $code): string
    {
        $address = Container::getInstance()->make(InstallationAddress::class);

        return self::scriptCommand($address->route('integrations.script', ['code' => $code]));
    }

    /**
     * Whether the account waits on no code or the code does not match.
     */
    private function isNotAcceptingCode(string $code): bool
    {
        return ! $this->isWaitingOnCode() || ! $this->hasDigestOf($code);
    }

    // ----------[ Scopes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->visibleTo($viewer);
    }

    /**
     * Limits the query to the actor's accounts.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the query to the accounts the actor may see: its own, those of the agents that work for it and those it
     * connected. The owner of the journal sees them all.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        if (app(JournalOwners::class)->includes($actor)) {
            return;
        }

        $actorIds = app(ActorUserReader::class)->idsUnder($actor->actorId());

        $query->where(static function (Builder $accounts) use ($actor, $actorIds): void {
            $accounts->whereIn('actor_id', $actorIds)->orWhere('owner_actor_id', $actor->actorId());
        });
    }

    /**
     * The accounts that sign in with the reference while no caller renews it.
     *
     * @param  Builder<IntegrationAccount>  $query
     * @param  string  $reference
     */
    #[Scope]
    protected function renewableOf(Builder $query, string $reference): void
    {
        $now = CarbonImmutable::now();

        $query->where('secret_reference', $reference)
            ->where(static fn (Builder $claim): Builder => $claim->whereNull('renewing_reference')
                ->orWhere('renewing_reference', '!=', $reference)
                ->orWhere('renewing_until', '<', $now));
    }

    /**
     * Loads the service each account was described by along with it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function loadingDescribedService(Builder $query): void
    {
        $query->with('describedService');
    }

    /**
     * Limits the query to the connected accounts whose sealed token the service's file still grants.
     *
     * @param  Builder<self>  $query
     * @param  IntegrationManifestData  $service
     */
    #[Scope]
    protected function approvedFor(Builder $query, IntegrationManifestData $service): void
    {
        $query->where('provider', $service->key)
            ->where('status', IntegrationAccountStatus::Connected)
            ->where('connection_hash', $service->connectionHash())
            ->whereNotNull('secret_reference');
    }

    /**
     * Limits the query to the connected GitHub accounts of the actor.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function connectedToGithub(Builder $query, Actor $actor): void
    {
        $query->forActor($actor->actorId())
            ->forProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Connected);
    }

    /**
     * Limits the query to the connected accounts of a Git server.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onGitServers(Builder $query): void
    {
        $query->whereNotNull('server')->where('status', IntegrationAccountStatus::Connected);
    }

    /**
     * Limits the query to the accounts at the Git server.
     *
     * @param  Builder<self>  $query
     * @param  string  $server
     */
    #[Scope]
    protected function onServer(Builder $query, string $server): void
    {
        $query->where('server', $server);
    }

    /**
     * Limits the query to the accounts signed in to the Git server with the user name.
     *
     * @param  Builder<self>  $query
     * @param  string  $server
     * @param  string  $username
     */
    #[Scope]
    protected function onServerAs(Builder $query, string $server, string $username): void
    {
        $query->onServer($server)->where('login', $username);
    }

    /**
     * Limits the query to the accounts of described services and Git servers whose icon was not looked up in the last
     * month, or was not found more than a day ago.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingIcon(Builder $query): void
    {
        $query->where(self::describedOrServer(...))->where(self::iconDue(...));
    }

    /**
     * Limits the query to the accounts whose key ends by the day and whose user is not notified of that yet.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $day
     */
    #[Scope]
    protected function withKeyEndingBy(Builder $query, Carbon $day): void
    {
        $query->where('status', IntegrationAccountStatus::Connected)
            ->where('key_ends_on', '<=', $day->toDateString())
            ->where(static fn (Builder $either) => $either
                ->whereNull('key_end_noted_for')
                ->orWhereColumn('key_end_noted_for', '!=', 'key_ends_on'));
    }

    /**
     * Limits the query to the accounts these actors manage.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ownerIds
     */
    #[Scope]
    protected function forOwners(Builder $query, array $ownerIds): void
    {
        $query->whereIn('owner_actor_id', $ownerIds);
    }

    /**
     * Limits the query to the accounts with this choice on updates of the journal.
     *
     * @param  Builder<self>  $query
     * @param  UpdateUse  $use
     */
    #[Scope]
    protected function whereUpdateUse(Builder $query, UpdateUse $use): void
    {
        $query->where('update_use', $use);
    }

    /**
     * Limits the query to the accounts these actors manage, and those with one of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ownerIds
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function forOwnersOrIds(Builder $query, array $ownerIds, array $ids): void
    {
        $query->where(static fn (Builder $either) => $either
            ->whereIn('owner_actor_id', $ownerIds)
            ->orWhereIn('id', $ids));
    }

    /**
     * Limits the query to the accounts with the service.
     *
     * @param  Builder<self>  $query
     * @param  string  $provider
     */
    #[Scope]
    protected function forProvider(Builder $query, string $provider): void
    {
        $query->where('provider', $provider);
    }

    /**
     * Limits the query to the accounts in the status.
     *
     * @param  Builder<self>  $query
     * @param  IntegrationAccountStatus  $status
     */
    #[Scope]
    protected function withStatus(Builder $query, IntegrationAccountStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Limits the query to the accounts that wait for the code, while it is still valid.
     *
     * @param  Builder<self>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function waitingOnCode(Builder $query, string $code): void
    {
        $query->where('status', IntegrationAccountStatus::Waiting->value)
            ->where('code_digest', self::digestOf($code))
            ->where('code_expires_at', '>', now());
    }

    /**
     * Narrows the accounts to those of described services and of Git servers.
     *
     * @param  Builder<self>  $either
     */
    private static function describedOrServer(Builder $either): void
    {
        $either->whereHas('describedService')->orWhere(self::ownServer(...));
    }

    /**
     * Narrows the accounts to those of a server that is not GitLab itself.
     *
     * @param  Builder<self>  $server
     */
    private static function ownServer(Builder $server): void
    {
        $server->whereNotNull('server')->where('provider', '!=', GitlabVersionControl::KEY);
    }

    /**
     * Narrows the accounts to those whose icon is to be looked up.
     *
     * @param  Builder<self>  $either
     */
    private static function iconDue(Builder $either): void
    {
        $either->whereNull('icon_sought_at')
            ->orWhere('icon_sought_at', '<', now()->subMonth())
            ->orWhere(self::iconMissed(...));
    }

    /**
     * Narrows the accounts to those whose icon was not found more than a day ago.
     *
     * @param  Builder<self>  $missed
     */
    private static function iconMissed(Builder $missed): void
    {
        $missed->whereNull('service_icon_id')->where('icon_sought_at', '<', now()->subDay());
    }
}
