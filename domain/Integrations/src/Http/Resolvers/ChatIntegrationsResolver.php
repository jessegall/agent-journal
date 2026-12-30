<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Data\ChatIntegrationsData;
use Domain\Integrations\Data\ChatRepositoryLineData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\Support\ChatAccountLineReader;
use Domain\Integrations\Http\Support\ChatRepositoryLineReader;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Override;

/**
 * What the agents of the chat may use, as the chat's Integrations card shows it.
 *
 * @implements PageResolver<ChatIntegrationsData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatIntegrationsResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private ChatRequest $request,
        private CurrentActor $current,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ChatAccountLineReader $accounts,
        private ChatRepositoryLineReader $lines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->request->recordId());
    }

    /**
     * The accounts of the viewer, those of others that are on, and the repositories they reach.
     */
    #[Override]
    public function resolve(): ChatIntegrationsData
    {
        $chatId = $this->request->recordId();
        $viewer = $this->current->actor();
        $accounts = $this->accounts->accountsIn($chatId, $viewer);

        $withRepositories = array_filter(
            $accounts,
            static fn (IntegrationAccount $account): bool => $account->keepsRepositories(),
        );

        $whole = $this->withAccess($withRepositories, $chatId, ChatAccountAccess::All);
        $limited = $this->withAccess($withRepositories, $chatId, ChatAccountAccess::Chosen);

        $lines = $this->lines->linesOfAll($whole, count($withRepositories) > 1);

        $listed = $this->listedLines($limited, $chatId, $viewer);

        $lines = [...$lines, ...$listed];

        return new ChatIntegrationsData(
            accounts: array_map($this->accounts->accountLineOf(?, $chatId, $viewer), $accounts),
            hasRepositories: $withRepositories !== [] || $lines !== [],
            repositories: $lines,
            emptyNote: $this->lines->keptNote($chatId),
            canAdd: array_any($limited, static fn (IntegrationAccount $account): bool => $account->isOwnedBy($viewer)),
            isOnMachine: $this->isOnMachine($chatId),
            manageHref: route('integrations.index'),
        );
    }

    /**
     * Those of the accounts that have the access in the chat.
     *
     * @param  array<int, IntegrationAccount>  $accounts
     * @param  string  $chatId
     * @param  ChatAccountAccess  $access
     * @return list<IntegrationAccount>
     */
    private function withAccess(array $accounts, string $chatId, ChatAccountAccess $access): array
    {
        return array_values(array_filter($accounts, fn (IntegrationAccount $account): bool => $this->accounts
            ->accessOf($account, $chatId)
            ->is($access)));
    }

    /**
     * Whether something here waits for the viewer: a repository to allow in the chat, or an integration of the owner of the
     * chat to sign in to.
     */
    public function needsViewer(): bool
    {
        $viewerId = $this->current->actor()->actorId();

        return $this->hasRequestFor($viewerId)
            || $this->request->record()->ownerActorId->select($viewerId)->isDefined()
            && IntegrationAccount::query()
                ->forOwners([$viewerId])
                ->withStatus(IntegrationAccountStatus::Waiting)
                ->exists();
    }

    /**
     * Whether the user is asked to allow a repository in the chat.
     */
    private function hasRequestFor(string $userId): bool
    {
        return RepositoryRequest::query()
            ->forChat($this->request->recordId())
            ->ofAccountOwner($userId)
            ->waiting()
            ->exists();
    }

    /**
     * Whether an agent of the chat works in a terminal on the computer of its user.
     */
    private function isOnMachine(string $chatId): bool
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($chatId), new ActorIds());

        return $this->agents->findMany(AgentFilters::forActors($memberIds))
            ->contains(static fn (AgentContract $agent): bool => ! $agent->worksInAgentContainer);
    }

    /**
     * The lines the chat lists.
     *
     * @param  array<array-key, mixed>  $limited
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<ChatRepositoryLineData>
     */
    private function listedLines(array $limited, string $chatId, Actor $viewer): array
    {
        if ($limited === []) {
            return $this->lines->linesOfLenders($chatId, $viewer);
        }

        return $this->lines->linesOfList($chatId, $viewer);
    }
}
