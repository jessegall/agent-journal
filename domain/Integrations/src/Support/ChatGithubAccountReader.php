<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Finds the GitHub account of the chat an agent works for now, as the owner of the account chose it there.
 */
final readonly class ChatGithubAccountReader
{
    public function __construct(
        private DriverRunStore $runs,
        private UserChats $chats,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The account the agent may work with; none without a choice, and none once its owner left the chat. A subagent works
     * with the account of the chat its work is shown in.
     *
     * @param  Actor  $agent
     * @return Option<IntegrationAccount>
     */
    public function accountOf(Actor $agent): Option
    {
        $workedInId = $this->runs->openRunOfActor($agent->actorId())->flatMap(
            static fn (DriverRun $run): Option => InboxSubject::inboxIdOf($run->subject),
        );

        return $this->chats->shownFor($agent->actorId(), $workedInId)->flatMap($this->accountIn(...));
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
