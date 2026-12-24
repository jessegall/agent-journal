<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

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
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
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
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Integrations\Actions\ActionReference;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\IntegrationAccountActionsData;
use Domain\Integrations\Data\IntegrationAccountListItemData;
use Domain\Integrations\Data\IntegrationAccountReaderData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dto\IntegrationIdentity;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationAccountType;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Events\ConnectCodeRenewed;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationAccountRenamed;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Events\IntegrationAccountReviewed;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\Concerns\Api\IntegrationAccountRelationApi;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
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
 * @property int $version
 * @property ClearableOption<string> $name
 * @property ClearableOption<IntegrationDefinitionData> $definition
 * @property array<array-key, mixed> $allowed_chats
 * @property ClearableOption<string> $inbox_id
 * @property ClearableOption<string> $sign_in_refused_at
 * @property ClearableOption<string> $key_token
 * @property-read mixed $type
 * @property-read Option<string> $connect_command
 * @property-read Collection<int, RepositoryImport> $imports
 * @property-read int|null $imports_count
 * @property-read Collection<int, RepositoryImport> $newestImports
 * @property-read int|null $newest_imports_count
 * @property-read Models\Actor $ownerActor
 * @property-read Collection<int, IntegrationProposal> $proposals
 * @property-read int|null $proposals_count
 * @property-read string $recipient_name
 * @property-read string $service_name
 * @property-read Collection<int, IntegrationVersion> $versions
 * @property-read int|null $versions_count
 * @property-read Collection<int, RepositoryImport> $waitingImports
 * @property-read int|null $waiting_imports_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> approvedFor(\Domain\Integrations\Data\IntegrationManifestData $service)
 * @method static \App\Engine\Domains\ModelQuery<static> connectedToGithub(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> described()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forOwners(list<string> $ownerIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forProvider(string $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usedInOneOf(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Integrations\Enums\IntegrationAccountStatus $status)
 *
 * @mixin \Eloquent
 */
#[Searchable('login')]
#[SequenceNumber('number')]
#[Table('integration_accounts')]
#[ReloadSignal(IntegrationAccountEvent::class)]
#[Mentionable(['connection', 'integration'], ['number' => ColumnMatch::Number])]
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

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'login';

    /**
     * The code minutes.
     */
    private const int CODE_MINUTES = 10;

    /**
     * The unique key that keeps one account per actor and service, of every service but GitHub.
     */
    private const string ONE_PER_SERVICE = 'integration_accounts_actor_id_provider_unique';

    /**
     * The most imports an account's page shows.
     */
    private const int RECENT_IMPORT_LIMIT = 10;

    /**
     * What the key of a described service starts with; the id of its account follows.
     */
    private const string DESCRIBED = 'i:';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => IntegrationAccountStatus::Waiting,
        'type' => IntegrationAccountType::Shipped,
        'version' => 1,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => IntegrationAccountStatus::class,
            'type' => IntegrationAccountType::class,
            'code_expires_at' => 'datetime',
            'code_digest' => ClearableOption::class,
            'login' => ClearableOption::class,
            'remote_id' => ClearableOption::class,
            'secret_reference' => ClearableOption::class,
            'connection_hash' => ClearableOption::class,
            'reads_hash' => ClearableOption::class,
            'name' => ClearableOption::class,
            'definition' => ClearableOption::asCast(IntegrationDefinitionData::class),
            'allowed_chats' => 'array',
            'inbox_id' => ClearableOption::class,
            'key_token' => ClearableOption::class,
            'sign_in_refused_at' => ClearableOption::class,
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

        $account->giveNewCode();

        foreach ($name as $given) {
            $account->name = $given;
        }

        $account->saveUnlessTaken($service);

        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    /**
     * A connected account of a service the actor described and reviewed, with the reference of its sealed sign-in.
     */
    public static function createDescribed(Actor $actor, SealedIntegration $sealed): self
    {
        $service = $sealed->service;
        $account = new self();

        $account->id = $service->accountId;

        $account->setActor($actor);

        $account->setOwnerActor($actor);

        $account->provider = self::describedProviderOf($service->accountId);
        $account->type = IntegrationAccountType::Described;
        $account->status = IntegrationAccountStatus::Connected;
        $account->code_expires_at = now();
        $account->name = $service->name;
        $account->definition = $service->definition;

        foreach ($sealed->signInReference as $reference) {
            $account->secret_reference = $reference;
        }

        foreach ($sealed->keyToken as $token) {
            $account->key_token = $token;
        }

        foreach ($service->inboxId as $inboxId) {
            $account->inbox_id = $inboxId;
        }

        $account->save();

        IntegrationVersion::create($account, $actor, $service);

        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the described service what its owner reviewed anew, with a new sign-in when it has one, and gives back the
     * reference it no longer uses. An action that did not change keeps its version, and no chat allows everything any
     * more once an action that does more than read is new or changed.
     *
     * @param  Actor  $actor
     * @param  SealedIntegration  $sealed
     * @return Option<string>
     */
    public function describeAgain(Actor $actor, SealedIntegration $sealed): Option
    {
        $service = $sealed->service;

        $this->assertHeldBy($this->owner_actor_id, $actor);
        $this->assertVersion($service->version);

        $previous = $this->describedDefinition();

        if ($sealed->signInReference->isEmpty()) {
            self::assertKeepsSignIn($previous, $service->definition);
        }

        $this->version++;
        $this->name = $service->name;
        $this->definition = $service->definition->replacing($previous, $this->version);

        if ($this->describedDefinition()->changesWritesIn($this->version)) {
            $this->allowed_chats = [];
        }

        $unused = $this->replaceSignIn($sealed);

        $this->save();

        $this->createVersion($actor, $service);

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
     * Lets the agents of the chat do everything with the account without asking each time; only the owner may.
     */
    public function allowAllIn(string $inboxId, Actor $actor): void
    {
        $this->assertHeldBy($this->owner_actor_id, $actor);

        $this->allowed_chats = array_values(array_unique([...$this->allowed_chats, $inboxId]));

        $this->save();

        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Makes the agents of the chat request the owner's approval again before anything that does more than read; only
     * the owner may.
     */
    public function stopAllowingAllIn(string $inboxId, Actor $actor): void
    {
        $this->assertHeldBy($this->owner_actor_id, $actor);

        $this->allowed_chats = array_values(array_diff($this->allowed_chats, [$inboxId]));

        $this->save();

        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Has the agents of its own chat use the integration, or those of every chat of its owner; nobody but the owner may.
     */
    public function useIn(Actor $actor, IntegrationReach $reach): void
    {
        $this->assertHeldBy($this->owner_actor_id, $actor);

        if ($reach->is(IntegrationReach::OneChat)) {
            $this->inbox_id = $this->firstInboxId()->getOrThrow(IntegrationAccountRefused::withoutChat());
        } else {
            $this->inbox_id->clear();
        }

        $this->save();

        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    /**
     * Puts a renewed sign-in in the place of the one it was renewed from; refused when the account holds another by now.
     */
    public function renewSignIn(RenewSignInData $data): void
    {
        $this->assertHoldsSignIn($data->previousReference);

        $this->secret_reference = $data->reference;

        $this->sign_in_refused_at->clear();

        $this->pointAtKey($data->keyToken);

        $this->save();

        $this->raise(new IntegrationAccountRenewed($this->id, $this->number, $this->actor_id));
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

        $previous = $this->secretReference();

        $this->login = $sealed->identity->login;
        $this->secret_reference = $sealed->reference;
        $this->reads_hash = $data->approval;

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
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->visibleTo($viewer);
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
     * The imports of the account whose clone has not ended yet.
     *
     * @return HasMany<RepositoryImport, $this>
     */
    public function waitingImports(): HasMany
    {
        return $this->imports()->waiting();
    }

    /**
     * Every version of the described service.
     *
     * @return HasMany<IntegrationVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(IntegrationVersion::class, 'account_id');
    }

    /**
     * What agents proposed that became this integration, or changed it.
     *
     * @return HasMany<IntegrationProposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(IntegrationProposal::class, 'account_id');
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
     * Whether the agents of one of the chats may do everything with the account without asking.
     *
     * @param  list<string>  $inboxIds
     * @return bool
     */
    public function allowsAllIn(array $inboxIds): bool
    {
        return array_intersect($this->allowed_chats, $inboxIds) !== [];
    }

    /**
     * Whether the owner may put a new token in the place of the saved one: the account is connected and its reads are
     * approved, or wait for that.
     */
    public function takesNewToken(): bool
    {
        return ! $this->isDescribed()
            && $this->readiness()->isOneOf(IntegrationReadiness::ApprovalNeeded, IntegrationReadiness::Ready);
    }

    /**
     * Whether the account is of a service its owner described, and not of one that ships with the journal.
     */
    public function isDescribed(): bool
    {
        return $this->type->is(IntegrationAccountType::Described);
    }

    /**
     * Whether the actor manages the account, and so may change and remove it.
     */
    public function isOwnedBy(Actor $actor): bool
    {
        return $this->owner_actor_id === $actor->actorId();
    }

    /**
     * Whether the account waits for a token a user pastes on its service's token page, as the service has no command
     * line way.
     */
    public function takesTokenOnPage(): bool
    {
        return $this->readiness()->is(IntegrationReadiness::Waiting) && ! $this->allowsCommandLine();
    }

    /**
     * Whether the account's service lets a user connect it with the line that runs the service's command line tool.
     */
    public function allowsCommandLine(): bool
    {
        return $this->approvedService()->filter(self::hasCommandLine(...))->isDefined();
    }

    /**
     * Whether the account can give Git access for GitHub projects: connected under a file that still grants it.
     */
    public function canClone(): bool
    {
        return $this->isConnected() && $this->approvedService()->filter(self::offersProjects(...))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The one chat the integration belongs to: where it is used, or else where an agent first proposed it; none for one
     * its owner added alone.
     *
     * @return Option<string>
     */
    public function firstInboxId(): Option
    {
        if ($this->inbox_id->isDefined()) {
            return Option::fromOption($this->inbox_id);
        }

        return $this->proposals()
            ->approved()
            ->oldest('id')
            ->option()
            ->map(static fn (IntegrationProposal $proposal): string => $proposal->inbox_id);
    }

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
        return "{$this->actor_id}|{$this->provider}";
    }

    /**
     * The name the sign-in of a described service is sealed under before its account is made.
     */
    public static function describedSecretOwner(string $actorId, string $accountId): string
    {
        return "{$actorId}|".self::describedProviderOf($accountId);
    }

    /**
     * The service its owner described; refused for an account of a service with a file in the journal.
     */
    public function describedDefinition(): IntegrationDefinitionData
    {
        return $this->definition->getOrThrow(IntegrationAccountRefused::unavailable());
    }

    /**
     * What the service offered in the version; none when there is no such version.
     *
     * @param  int  $number
     * @return Option<IntegrationDefinitionData>
     */
    public function definitionAt(int $number): Option
    {
        return $this->versions()->withNumber($number)->option()->map(
            static fn (IntegrationVersion $version): IntegrationDefinitionData => $version->definition,
        );
    }

    /**
     * The service as it was before the version, to bring back under the name it has now unless that version renamed it;
     * refused unless the account still has the version, and there is one before it.
     */
    public function serviceBefore(int $number): DescribedServiceData
    {
        $this->assertVersion($number);

        $undone = $this->versionAt($number);
        $before = $this->versionAt($number - 1);

        return DescribedServiceData::validateAndCreate([
            'accountId' => $this->id,
            'name' => $undone->name === $before->name ? $this->displayName() : $before->name,
            'definition' => $before->definition,
            'signIn' => new None(),
            'version' => $number,
            'restoredNumber' => $before->number,
        ]);
    }

    /**
     * The address the described service answers at.
     */
    public function describedAddress(): string
    {
        return $this->describedDefinition()->destination;
    }

    /**
     * The service the account was connected under, as its checked file offers it now; none when the file is gone or
     * now connects somewhere else, and for a service its owner described, which has no file.
     *
     * @return Option<IntegrationManifestData>
     */
    public function approvedService(): Option
    {
        if ($this->isDescribed()) {
            return new None();
        }

        $services = Container::getInstance()->make(IntegrationRegistry::class);

        return $services->find($this->provider)->filter($this->isGrantedFor(...));
    }

    /**
     * The action of the described service the reference names, with what its request needs; none when it changed since.
     *
     * @param  ActionReference  $reference
     * @param  bool  $needsApproval  whether the owner allows each request; always for an action that does more than read
     * @return Option<OfferedAction>
     */
    public function offer(ActionReference $reference, bool $needsApproval): Option
    {
        return $this->describedDefinition()->find($reference->key, $reference->version)->map(
            $this->offerOf(?, $needsApproval),
        );
    }

    /**
     * An action that only reads and takes nothing, to try another sealed sign-in with; none when the service has none
     * that signs in.
     *
     * @param  string  $reference
     * @return Option<OfferedAction>
     */
    public function offerToTry(string $reference): Option
    {
        $action = array_find(
            $this->describedDefinition()->actions,
            static fn (IntegrationActionData $action): bool => $action->canTrySignIn(),
        );

        return Option::fromValue($action)->map($this->offerSignedWith(?, new Some($reference)));
    }

    /**
     * Every action of the described service, as an agent that works for the account's owner may use them: reads at
     * once, anything more only once the owner allows the request.
     *
     * @return list<OfferedAction>
     */
    public function offersWithApproval(): array
    {
        return array_map(
            fn (IntegrationActionData $action): OfferedAction => $this->offerOf($action, needsApproval: false),
            $this->describedDefinition()->actions,
        );
    }

    /**
     * Every action of the described service without a request for approval: the owner allowed all of it in a chat of
     * the agent.
     *
     * @return list<OfferedAction>
     */
    public function offersAllowedOutright(): array
    {
        return array_map(
            fn (IntegrationActionData $action): OfferedAction => $this->offerOf($action, false)->withoutApproval(),
            $this->describedDefinition()->actions,
        );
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

        if ($this->isDescribed()) {
            return IntegrationReadiness::Connected;
        }

        foreach ($this->approvedService() as $service) {
            return $this->readinessUnder($service);
        }

        return IntegrationReadiness::Changed;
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
        return $this->approvedService()->map(static fn (IntegrationManifestData $service): Icon => $service->icon())
            ->getOrElse(Icon::Connections);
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
     * The reference of the sealed token for a read; refused unless the account's reads are approved.
     */
    public function readReference(): string
    {
        $this->assertReadable();

        return $this->secretReference();
    }

    /**
     * The reference of the sealed GitHub token, for its own user; refused for anyone else, as if there is no such account.
     */
    public function githubReferenceFor(Actor $actor): string
    {
        $this->assertUsedBy($actor);

        return $this->githubReference();
    }

    /**
     * The reference of the sealed GitHub token for Git; refused unless the account can clone.
     */
    public function githubReference(): string
    {
        $this->assertCanClone();

        return $this->secretReference();
    }

    /**
     * The account with its login, the line that connects it while it waits, and its imports.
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
     * The account's imports as reader lines, newest first.
     *
     * @return list<ReaderLineData>
     */
    public function importLines(): array
    {
        return $this->getRecentImports(self::RECENT_IMPORT_LIMIT)->map(self::lineOf(...))->values()->all();
    }

    /**
     * The integration account's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return IntegrationAccountActionsData::from($this);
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
     * Refuses a change made on another version of the account than it has now.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw IntegrationAccountRefused::approvalChanged();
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

    /**
     * Refuses a service at another address, or with another way to sign in, that brings no sign-in of its own.
     */
    private static function assertKeepsSignIn(
        IntegrationDefinitionData $previous,
        IntegrationDefinitionData $next,
    ): void {
        if (! $next->takesSignInOf($previous)) {
            throw ServiceDraftRefused::signInMissing();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The version with the number; refused when it was not kept.
     */
    private function versionAt(int $number): IntegrationVersion
    {
        return $this->versions()
            ->withNumber($number)
            ->option()
            ->getOrThrow(IntegrationAccountRefused::approvalChanged());
    }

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
     * The action as an agent may use it; one that does more than read always waits for the owner's allowance.
     */
    private function offerOf(IntegrationActionData $action, bool $needsApproval): OfferedAction
    {
        $offer = $this->offerSignedWith($action, Option::fromOption($this->secret_reference));

        if ($needsApproval || ! $action->isRead) {
            return $offer;
        }

        return $offer->withoutApproval();
    }

    /**
     * The action with the sealed sign-in the reference names, which waits for approval.
     *
     * @param  IntegrationActionData  $action
     * @param  Option<string>  $reference
     * @return OfferedAction
     */
    private function offerSignedWith(IntegrationActionData $action, Option $reference): OfferedAction
    {
        return new OfferedAction(
            $this->id,
            $this->service_name,
            $this->describedDefinition(),
            $action,
            $reference,
            $this->secretOwner(),
            needsApproval: true,
        );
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
     * How far the connected or waiting account is from being read under the service's file.
     */
    private function readinessUnder(IntegrationManifestData $service): IntegrationReadiness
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
     * The reference of the sealed token; refused while the account is not connected.
     */
    private function secretReference(): string
    {
        return $this->secret_reference->getOrThrow(IntegrationAccountRefused::notConnected($this->number));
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
     * Whether the service brings the journal's GitHub project flow.
     */
    private static function offersProjects(IntegrationManifestData $service): bool
    {
        return $service->offersProjects();
    }

    /**
     * The name of the actor the account is for.
     */
    private function nameOfRecipient(): string
    {
        return Container::getInstance()->make(ActorNameReader::class)->nameOf($this->actor_id);
    }

    /**
     * The service's name, the one its owner gave a described one, or its key when no checked file offers it now.
     */
    private function nameOfService(): string
    {
        if ($this->isDescribed()) {
            return $this->name->getOrElse($this->provider);
        }

        $services = Container::getInstance()->make(IntegrationRegistry::class);

        return $services->find($this->provider)->map(self::nameOf(...))->getOrElse($this->provider);
    }

    /**
     * The service's name.
     */
    private static function nameOf(IntegrationManifestData $service): string
    {
        return $service->name;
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
     * One import as a reader line: its repository and its status.
     */
    private static function lineOf(RepositoryImport $import): ReaderLineData
    {
        return ReaderLineData::from([
            'text' => $import->repository,
            'note' => $import->status->value,
        ]);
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
     * Limits the query to the accounts the actor may see: its own, and every user's for the owner of the journal.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        if (! app(JournalOwners::class)->includes($actor)) {
            $query->forActor($actor->actorId());
        }
    }

    /**
     * Limits the query to the accounts of a service their owner described, by its name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function described(Builder $query): void
    {
        $query->where('type', IntegrationAccountType::Described)->orderBy('name')->orderBy('number');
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
        $query->where('type', IntegrationAccountType::Shipped)
            ->where('provider', $service->key)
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
     * Limits the query to the accounts that are used in one of the chats, or in every chat of their owner.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function usedInOneOf(Builder $query, array $inboxIds): void
    {
        $query->where(static fn (Builder $reach): Builder => $reach
            ->whereNull('inbox_id')
            ->orWhereIn('inbox_id', $inboxIds));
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
}
