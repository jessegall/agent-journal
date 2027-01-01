<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\RootModel;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Events\RepositoryRequestAnswered;
use Domain\Integrations\Events\RepositoryRequested;
use Domain\Integrations\Events\RepositoryRequestEvent;
use Domain\Integrations\Models\Concerns\Api\RepositoryRequestRelationApi;
use Domain\Integrations\Resources\RepositoryRequestResource;
use Domain\Integrations\Support\OpenRepositories;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * What the user of an account is asked for a chat: to allow repositories an agent was refused there, or to let the agents
 * of somebody else reach some with that account.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $account_id
 * @property string $actor_id
 * @property bool $is_for_others
 * @property DataCollection<int, RequestedRepositoryData> $repositories
 * @property ClearableOption<string> $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount $account
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccountOwner(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('repository_requests')]
#[ReloadSignal(RepositoryRequestEvent::class)]
final class RepositoryRequest extends RootModel
{
    use RepositoryRequestRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['repositories' => '[]'];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_for_others' => 'boolean',
            'repositories' => DataCollection::asCast(RequestedRepositoryData::class),
            'ended_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Asks the user of the account for the repository in the chat, together with what still waits there.
     *
     * @param  Actor  $actor  who wants to reach it
     * @param  IntegrationAccount  $account
     * @param  string  $inboxId
     * @param  RequestedRepositoryData  $repository
     * @return self
     */
    public static function create(
        Actor $actor,
        IntegrationAccount $account,
        string $inboxId,
        RequestedRepositoryData $repository,
    ): self {
        $isForOthers = ! $account->isOwnedBy($actor) && new UserActorType()->includes($actor);

        $request = self::query()
            ->forAccount($account->id)
            ->forChat($inboxId)
            ->where('is_for_others', $isForOthers)
            ->waiting()
            ->option()
            ->getOrCall(static fn (): self => new self());

        $request->account_id = $account->id;
        $request->inbox_id = $inboxId;
        $request->actor_id = $actor->actorId();
        $request->is_for_others = $isForOthers;

        $request->repositories = DataCollection::of(RequestedRepositoryData::class, [
            ...$request->repositories,
            $repository,
        ]);

        $request->save();

        $request->raise(new RepositoryRequested($request->id, $request->inbox_id, $request->account_id));

        return $request;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the answer to the repository at the address, or to each that waits when there is none, and gives those back.
     *
     * @param  RepositoryAnswer  $answer
     * @param  Option<RepositoryAddress>  $only
     * @return list<RepositoryAddress>
     */
    public function answer(RepositoryAnswer $answer, Option $only = new None()): array
    {
        $addresses = $this->noteAnswer($answer, $only);

        $this->save();

        $this->raise(new RepositoryRequestAnswered($this->id, $this->inbox_id, $this->account_id));

        return $addresses;
    }

    /**
     * Allows in each of the requests the repositories its chat opens by now, and gives back those that changed.
     *
     * @param  Collection<int, self>  $requests
     * @param  OpenRepositories  $open
     * @return Collection<int, self>
     */
    public static function allowOpened(Collection $requests, OpenRepositories $open): Collection
    {
        $changed = $requests->filter(static fn (self $request): bool => $request->noteOpened($open))->values();
        $rows = $changed->map(static fn (self $request): array => $request->getAttributes())->all();

        self::query()->upsert($rows, ['id'], ['repositories', 'ended_at']);

        foreach ($changed as $request) {
            $request->raise(new RepositoryRequestAnswered($request->id, $request->inbox_id, $request->account_id));
        }

        return $changed;
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The account the repositories are reached with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the user of the account got a request for the repository in the chat before, whatever the answer was.
     */
    public static function wasMade(IntegrationAccount $account, string $inboxId, RepositoryAddress $address): bool
    {
        return self::query()->forAccount($account->id)->forChat($inboxId)->get()->contains->includes($address);
    }

    /**
     * Whether a repository in it still waits for an answer.
     */
    public function isWaiting(): bool
    {
        return $this->ended_at->isEmpty();
    }

    /**
     * Whether its user allowed a repository in it.
     */
    public function holdsAllowed(): bool
    {
        return array_any(
            $this->decidedRepositories(),
            static fn (
                RequestedRepositoryData $repository,
            ): bool => $repository->answer->isNot(RepositoryAnswer::Denied),
        );
    }

    /**
     * Whether the repository at the address is in it.
     */
    public function includes(RepositoryAddress $address): bool
    {
        return array_any(
            iterator_to_array($this->repositories),
            static fn (RequestedRepositoryData $repository): bool => $repository->isAt($address),
        );
    }

    // ----------[ Getters ]----------

    /**
     * The repositories the user decided about.
     *
     * @return list<RequestedRepositoryData>
     */
    public function decidedRepositories(): array
    {
        $decided = array_filter(
            iterator_to_array($this->repositories),
            static fn (RequestedRepositoryData $repository): bool => $repository->isDecided(),
        );

        return array_values($decided);
    }

    /**
     * The repositories that wait for an answer.
     *
     * @return list<RequestedRepositoryData>
     */
    public function waitingRepositories(): array
    {
        return array_values(array_filter(
            iterator_to_array($this->repositories),
            static fn (RequestedRepositoryData $repository): bool => $repository->isWaiting(),
        ));
    }

    /**
     * The answer for the repository at the address; that it waits when it is not in it.
     */
    public function answerTo(RepositoryAddress $address): RepositoryAnswer
    {
        $found = array_find(
            iterator_to_array($this->repositories),
            static fn (RequestedRepositoryData $repository): bool => $repository->isAt($address),
        );

        return $found->answer ?? RepositoryAnswer::Waiting;
    }

    /**
     * The repositories with the answer.
     *
     * @param  RepositoryAnswer  $answer
     * @return list<RequestedRepositoryData>
     */
    public function repositoriesWith(RepositoryAnswer $answer): array
    {
        return array_values(array_filter(
            iterator_to_array($this->repositories),
            static fn (RequestedRepositoryData $repository): bool => $repository->answer->is($answer),
        ));
    }

    /**
     * What was allowed and what was not, a line for each that there is, in the words of the user who answered.
     */
    public function answerText(): string
    {
        $allowed = [
            ...$this->repositoriesWith(RepositoryAnswer::OneChat),
            ...$this->repositoriesWith(RepositoryAnswer::EveryChat),
        ];

        return implode("\n", [
            ...self::answerLineOf('allowed', $allowed),
            ...self::answerLineOf('denied', $this->repositoriesWith(RepositoryAnswer::Denied)),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RepositoryRequestResource
    {
        return RepositoryRequestResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Notes that each waiting repository the chat opens is allowed there, and says whether there was one.
     */
    private function noteOpened(OpenRepositories $open): bool
    {
        $allowed = [];

        foreach ($this->waitingRepositories() as $repository) {
            $address = $repository->address();

            if ($open->includes($this->account, $address)) {
                array_push($allowed, ...$this->noteAnswer(RepositoryAnswer::OneChat, new Some($address)));
            }
        }

        return $allowed !== [];
    }

    /**
     * Notes the answer on the repository at the address, or on each that waits when there is none, and gives those back.
     *
     * @param  RepositoryAnswer  $answer
     * @param  Option<RepositoryAddress>  $only
     * @return list<RepositoryAddress>
     */
    private function noteAnswer(RepositoryAnswer $answer, Option $only = new None()): array
    {
        $addresses = [];
        $repositories = [];

        foreach ($this->repositories as $repository) {
            $isMeant = $repository->isWaiting() && $only->map($repository->isAt(...))->getOrElse(true);

            if ($isMeant) {
                $addresses[] = $repository->address();
            }

            $repositories[] = $this->answeredWhenMeant($isMeant, $repository, $answer);
        }

        $this->repositories = DataCollection::of(RequestedRepositoryData::class, $repositories);

        if ($this->waitingRepositories() === []) {
            $this->ended_at = now();
        }

        return $addresses;
    }

    /**
     * The line that names the repositories with one answer; none without any.
     *
     * @param  string  $answer
     * @param  list<RequestedRepositoryData>  $repositories
     * @return list<string>
     */
    private static function answerLineOf(string $answer, array $repositories): array
    {
        if ($repositories === []) {
            return [];
        }

        $names = implode(', ', array_column($repositories, 'repository'));

        return [__("integrations.repository_request.{$answer}", ['repositories' => $names])];
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps what is asked for the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forChat(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Keeps what is asked of the account.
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
     * Keeps what is asked of one of the accounts.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function forAccounts(Builder $query, array $accountIds): void
    {
        $query->whereIn('account_id', $accountIds);
    }

    /**
     * Keeps what is asked of the accounts of the user.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forAccountOwner(Builder $query, string $actorId): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forOwners([$actorId]));
    }

    /**
     * Keeps what still waits for an answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * The repository with the answer, when it is meant.
     */
    private function answeredWhenMeant(
        bool $isMeant,
        RequestedRepositoryData $repository,
        RepositoryAnswer $answer,
    ): RequestedRepositoryData {
        if (! $isMeant) {
            return $repository;
        }

        return $repository->answered($answer);
    }
}
