<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Finds the GitHub account of the chat an agent works for, as the owner of the account chose it there.
 */
final readonly class ChatGithubAccountReader
{
    public function __construct(
        private UserChats $chats,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * The account the agent may work with in the chat its run or process began in; none without a choice, and none once
     * its owner left the chat. A subagent works with the account of the chat its work is shown in.
     *
     * @param  ContainerCaller  $caller
     * @return Option<IntegrationAccount>
     */
    public function accountOf(ContainerCaller $caller): Option
    {
        $workedInId = $caller->subject->flatMap(InboxSubject::inboxIdOf(...));

        return $this->chats->shownFor($caller->actorId, $workedInId)->flatMap($this->accountIn(...));
    }

    /**
     * The accounts of every chat the agent is in, and of the chat the work of a subagent is shown in, each once.
     *
     * @param  string  $actorId
     * @return list<IntegrationAccount>
     */
    public function accountsFor(string $actorId): array
    {
        $chatIds = $this->inboxes->findMany(InboxFilters::forActor($this->actors->actorOf($actorId)))
            ->map(static fn (InboxContract $chat): string => $chat->id)
            ->values()
            ->all();

        $shownIds = [...$chatIds, ...$this->chats->shownFor($actorId, new None())];
        $accounts = [];

        foreach (ChatGithubAccount::query()->forChats($shownIds)->pluck('inbox_id') as $chatId) {
            foreach ($this->accountIn($chatId)->filter(self::canClone(...)) as $account) {
                $accounts[$account->id] = $account;
            }
        }

        return array_values($accounts);
    }

    /**
     * Whether the account can still sign in to GitHub.
     */
    private static function canClone(IntegrationAccount $account): bool
    {
        return $account->canClone();
    }

    /**
     * The account chosen in the chat, while its owner is still in it.
     *
     * @param  string  $inboxId
     * @return Option<IntegrationAccount>
     */
    private function accountIn(string $inboxId): Option
    {
        $memberIds = $this->inboxes->findMemberIds($inboxId);

        return ChatGithubAccount::query()->forChat($inboxId)->option()
            ->map(static fn (ChatGithubAccount $chosen): IntegrationAccount => $chosen->account)
            ->filter(static fn (IntegrationAccount $account): bool => in_array($account->owner_actor_id, $memberIds, true));
    }
}
