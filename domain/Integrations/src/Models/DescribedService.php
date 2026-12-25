<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Integrations\Actions\ActionReference;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Contracts\ConnectedService;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Dto\WorkAllowance;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\Concerns\Api\DescribedServiceRelationApi;
use Domain\Integrations\Resources\DescribedServiceResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A service its owner described with a spec or an MCP address: what it offers in each version, the chats it is used in
 * and those that allow everything. Its account holds its name and signs in with it.
 *
 * @property string $id
 * @property string $account_id
 * @property int $version
 * @property IntegrationDefinitionData $definition
 * @property ClearableOption<string> $inbox_id
 * @property array<array-key, mixed> $allowed_chats
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount $account
 * @property-read Collection<int, IntegrationProposal> $proposals
 * @property-read int|null $proposals_count
 * @property-read Collection<int, IntegrationVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccounts(\App\Engine\Domains\ModelQuery<IntegrationAccount> $accounts)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usedInNoneOf(list<string> $inboxIds)
 *
 * @mixin \Eloquent
 */
#[Table('described_services')]
#[ReloadSignal(IntegrationAccountEvent::class)]
final class DescribedService extends RootModel implements ConnectedService
{
    use DescribedServiceRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'allowed_chats' => '[]',
    ];

    /**
     * In which chats each action is allowed is judged by the service itself.
     *
     * @var list<string>
     */
    protected $hidden = ['allowed_chats'];

    /**
     * @return array<string, mixed>
     *
     * @column definition \Domain\Integrations\Data\IntegrationDefinitionData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'definition' => IntegrationDefinitionData::class,
            'inbox_id' => ClearableOption::class,
            'allowed_chats' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The service the actor described and reviewed, with a connected account that holds its sealed sign-in.
     */
    public static function create(Actor $actor, SealedIntegration $sealed): self
    {
        $described = new self();

        $described->setAccount(IntegrationAccount::createDescribed($actor, $sealed));

        $described->definition = $sealed->service->definition;

        foreach ($sealed->service->inboxId as $inboxId) {
            $described->inbox_id = $inboxId;
        }

        $described->save();

        $described->createVersion($actor, $sealed->service);

        return $described;
    }

    /**
     * The service that signs in with the account; refused when the account is of no described service.
     */
    public static function ofAccount(string $accountId): self
    {
        return self::query()->forAccount($accountId)->firstOrFail();
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the service what its owner reviewed anew, with a new sign-in when it has one, and gives back the reference
     * its account no longer uses. An action that did not change keeps its version, and no chat allows everything any
     * more once an action that does more than read is new or changed.
     *
     * @param  Actor  $actor
     * @param  SealedIntegration  $sealed
     * @return Option<string>
     */
    public function describeAgain(Actor $actor, SealedIntegration $sealed): Option
    {
        $this->assertOwnedBy($actor);
        $this->assertReplaceableWith($sealed);

        $this->version++;
        $this->definition = $sealed->service->definition->replacing($this->definition, $this->version);

        if ($this->definition->changesWritesIn($this->version)) {
            $this->allowed_chats = [];
        }

        $this->save();

        $this->createVersion($actor, $sealed->service);

        return $this->lockedAccount()->signInTo($sealed);
    }

    /**
     * Lets the agents of the chat do everything with the service without asking each time; only its owner may.
     */
    public function allowAllIn(string $inboxId, Actor $actor): void
    {
        $this->assertOwnedBy($actor);

        $this->allowed_chats = array_values(array_unique([...$this->allowed_chats, $inboxId]));

        $this->saveChange();
    }

    /**
     * Makes the agents of the chat request the owner's approval again before anything that does more than read; only
     * the owner may.
     */
    public function stopAllowingAllIn(string $inboxId, Actor $actor): void
    {
        $this->assertOwnedBy($actor);

        $this->allowed_chats = array_values(array_diff($this->allowed_chats, [$inboxId]));

        $this->saveChange();
    }

    /**
     * Has the agents of its own chat use the service, or those of every chat of its owner; nobody but the owner may.
     */
    public function useIn(Actor $actor, IntegrationReach $reach): void
    {
        $this->assertOwnedBy($actor);

        if ($reach->is(IntegrationReach::OneChat)) {
            $this->inbox_id = $this->firstInboxId()->getOrThrow(IntegrationAccountRefused::withoutChat());
        } else {
            $this->inbox_id->clear();
        }

        $this->saveChange();
    }

    // ----------[ Relations ]----------

    /**
     * The account the service signs in with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class);
    }

    /**
     * Everything the service offered from one save to the next.
     *
     * @return HasMany<IntegrationVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(IntegrationVersion::class, 'service_id');
    }

    /**
     * What agents proposed that became this service, or changed it.
     *
     * @return HasMany<IntegrationProposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(IntegrationProposal::class, 'service_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether agents may do everything with the service without asking in a turn that counts for the chats: one of the
     * chats that offer it allows that, and so does every other one that reached the turn.
     */
    public function allowsAllIn(TurnChats $chats): bool
    {
        return array_intersect($this->allowed_chats, $chats->offeringIds) !== []
            && array_diff($chats->limitingIds, $this->allowed_chats) === [];
    }

    /**
     * Whether its owner allowed everything it does for the work, and none of its actions that do more than read is new
     * or changed since.
     */
    public function isCoveredBy(WorkAllowance $allowance): bool
    {
        return $allowance->accountId === $this->account_id
            && $allowance->allowedBy === $this->account->owner_actor_id
            && ! $this->definition->changesWritesAfter($allowance->version);
    }

    /**
     * Whether its owner can see that it answers with an action that only reads and takes nothing.
     */
    public function canReadPlainly(): bool
    {
        return $this->plainRead()->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The address the actions of the service go to.
     */
    public function address(): string
    {
        return $this->definition->destination;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameFor(IntegrationAccount $account): string
    {
        return $account->name->getOrElse($account->provider);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readinessOf(IntegrationAccount $account): IntegrationReadiness
    {
        return IntegrationReadiness::Connected;
    }

    /**
     * The one chat the service belongs to: where it is used, or else where an agent first proposed it; none for one its
     * owner added alone.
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
     * The version the service has now; none when it was not kept.
     *
     * @return Option<IntegrationVersion>
     */
    public function currentVersion(): Option
    {
        return $this->versions()->withNumber($this->version)->option();
    }

    /**
     * What the service was when it was set up; none when that was not kept.
     *
     * @return Option<IntegrationVersion>
     */
    public function originalVersion(): Option
    {
        return $this->versions()->orderBy('number')->option();
    }

    /**
     * The service as it was before the version, to bring back under the name it has now unless that version renamed it;
     * refused unless the service still has the version, and there is one before it.
     */
    public function serviceBefore(int $number): DescribedServiceData
    {
        $this->assertVersion($number);

        $undone = $this->versionAt($number);
        $before = $this->versionAt($number - 1);

        return DescribedServiceData::validateAndCreate([
            'accountId' => $this->account_id,
            'name' => $undone->name === $before->name ? $this->account->displayName() : $before->name,
            'definition' => $before->definition,
            'signIn' => new None(),
            'version' => $number,
            'restoredNumber' => $before->number,
        ]);
    }

    /**
     * The action the reference names, with what its request needs; none when it changed since.
     *
     * @param  ActionReference  $reference
     * @param  bool  $needsApproval  whether the owner allows each request; always for an action that does more than read
     * @return Option<OfferedAction>
     */
    public function offer(ActionReference $reference, bool $needsApproval): Option
    {
        return $this->definition->find($reference->key, $reference->version)->map($this->offerOf(?, $needsApproval));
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
            $this->definition->actions,
            static fn (IntegrationActionData $action): bool => $action->canTrySignIn(),
        );

        return Option::fromValue($action)->map($this->offerSignedWith(?, new Some($reference)));
    }

    /**
     * An action that only reads and takes nothing, with which its owner sees whether the service answers; none when it has
     * none.
     *
     * @param  Actor  $actor
     * @return Option<OfferedAction>
     */
    public function offerToRead(Actor $actor): Option
    {
        $this->assertOwnedBy($actor);

        return $this->plainRead()->map($this->offerOf(?, false));
    }

    /**
     * Every action, as an agent that works for the owner may use them: reads at once, anything more only once the owner
     * allows the request.
     *
     * @return list<OfferedAction>
     */
    public function offersWithApproval(): array
    {
        return array_map(
            fn (IntegrationActionData $action): OfferedAction => $this->offerOf($action, needsApproval: false),
            $this->definition->actions,
        );
    }

    /**
     * Every action without a request for approval: the owner allowed all of it in a chat of the agent.
     *
     * @return list<OfferedAction>
     */
    public function offersAllowedOutright(): array
    {
        return array_map(
            fn (IntegrationActionData $action): OfferedAction => $this->offerOf($action, false)->withoutApproval(),
            $this->definition->actions,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DescribedServiceResource
    {
        return DescribedServiceResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change made on another version than the service has now.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw IntegrationAccountRefused::approvalChanged();
        }
    }

    /**
     * Refuses anyone but who manages the account of the service, as if there is no such service.
     */
    private function assertOwnedBy(Actor $actor): void
    {
        $this->assertHeldBy($this->account->owner_actor_id, $actor);
    }

    /**
     * Refuses what was reviewed on another version, and a service at another address, or with another way to sign in,
     * that brings no sign-in of its own.
     */
    private function assertReplaceableWith(SealedIntegration $sealed): void
    {
        $this->assertVersion($sealed->service->version);

        if ($sealed->signInReference->isEmpty() && ! $sealed->service->definition->takesSignInOf($this->definition)) {
            throw ServiceDraftRefused::signInMissing();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The first action that only reads and takes nothing.
     *
     * @return Option<IntegrationActionData>
     */
    private function plainRead(): Option
    {
        $action = array_find(
            $this->definition->actions,
            static fn (IntegrationActionData $action): bool => $action->readsWithoutValues(),
        );

        return Option::fromValue($action);
    }

    /**
     * The account as it is now, held until the running command ends, so no renewed sign-in is lost.
     */
    private function lockedAccount(): IntegrationAccount
    {
        return $this->account()->lockForUpdate()->firstOrFail();
    }

    /**
     * Saves where the service may be used and says so.
     */
    private function saveChange(): void
    {
        $this->save();

        $this->raise(new IntegrationAccountUpdated(
            $this->account->id,
            $this->account->number,
            $this->account->actor_id,
        ));
    }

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
     * The action as an agent may use it; one that does more than read always waits for the owner's allowance.
     */
    private function offerOf(IntegrationActionData $action, bool $needsApproval): OfferedAction
    {
        $offer = $this->offerSignedWith($action, Option::fromOption($this->account->secret_reference));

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
            $this->account_id,
            $this->account->displayName(),
            $this->definition,
            $action,
            $reference,
            $this->account->secretOwner(),
            needsApproval: true,
        );
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the service that signs in with the account.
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
     * Limits the query to the services that sign in with one of the accounts.
     *
     * @param  Builder<self>  $query
     * @param  ModelQuery<IntegrationAccount>  $accounts
     */
    #[Scope]
    protected function forAccounts(Builder $query, ModelQuery $accounts): void
    {
        $query->whereIn('account_id', $accounts->select('id'));
    }

    /**
     * Limits the query to the services that are used in one chat, and not in any of these.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function usedInNoneOf(Builder $query, array $inboxIds): void
    {
        $query->whereNotNull('inbox_id')->whereNotIn('inbox_id', $inboxIds);
    }

    /**
     * Limits the query to the services that are used in the chat and in no other.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function usedOnlyIn(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Orders the services by the name and then the number of their account, and reads that account with each.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $account = IntegrationAccount::query()->whereColumn('integration_accounts.id', 'described_services.account_id');

        $query->with('account')
            ->orderBy($account->clone()->select('name'))
            ->orderBy($account->clone()->select('number'));
    }
}
