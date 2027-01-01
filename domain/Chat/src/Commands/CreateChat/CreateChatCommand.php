<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkspaceMode;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Data\StartedChatData;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Domain\Core\Inboxes\Enums\InboxListing;
use Override;

/**
 * Creates a chat: a new agent on the chosen account, model, effort and project, and an inbox between the actor and
 * that agent.
 *
 * @extends ChatCommand<StartedChatData>
 */
#[Atomic]
final readonly class CreateChatCommand extends ChatCommand implements StartsOutsideDispatch
{
    /**
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $project  the project the agent works in; none for a chat without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @param  Option<NewAgentSetup>  $setup  what the domain that starts the chat does with its agent; none for any other chat
     * @param  Option<FirstMessageData>  $message  the first message in the chat; none for a chat that starts empty
     * @param  array<string, string>  $choices  what was chosen for the agent, by the key of the choice
     * @param  Option<string>  $machine
     * @param  Option<string>  $sourceInbox
     * @param  Option<AgentPlace>  $place  where the agent runs; none for the server of the journal
     * @param  bool  $accountWasChosen
     * @param  Option<string>  $requestKey  the key under which the same request gives the same chat; none for one that
     *                                      always starts a chat
     * @param  Option<AgentChoice>  $agentChoice
     * @param  Option<WorkspaceMode>  $workspace
     * @param  Option<class-string<Domain>>  $extensionDomain  a domain of the extension the chat is of; none for any other
     * @param  Option<InboxListing>  $listing  whether the chat of an extension stands in the lists; none for listed
     * @param  Option<string>  $linkedFolder  the folder on a machine of the user the agent runs in; none for any other
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public CreateChatData $data,
        public Option $project = new None(),
        public Option $subject = new None(),
        public Option $setup = new None(),
        public Option $message = new None(),
        public array $choices = [],
        public Option $machine = new None(),
        public Option $sourceInbox = new None(),
        public Option $place = new None(),
        public bool $accountWasChosen = true,
        public Option $requestKey = new None(),
        public Option $agentChoice = new None(),
        public Option $workspace = new None(),
        public Option $extensionDomain = new None(),
        public Option $listing = new None(),
        public Option $linkedFolder = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return true;
    }
}
