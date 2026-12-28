<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Agents\Contracts\AgentSetup;
use Domain\Core\Agents\Data\StartedConversationData;
use Override;

/**
 * Gives the agent of a new chat what was chosen for it, and lets the domain that starts the chat set it up.
 */
final readonly class ChatAgentSetup implements AgentSetup
{
    /**
     * @param  NewAgentChoices  $choices
     * @param  array<string, string>  $chosen  the chosen option by the key of its choice
     * @param  AccountProvider  $driver
     * @param  CreateChatData  $data
     * @param  Option<NewAgentSetup>  $setup
     */
    public function __construct(
        private NewAgentChoices $choices,
        private array $chosen,
        private AccountProvider $driver,
        private CreateChatData $data,
        private Option $setup = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function applyTo(StartedConversationData $conversation): void
    {
        $this->choices->giveTo($conversation->agentActorId, $this->chosen);

        foreach ($this->setup as $setup) {
            $setup->setUp($conversation->agentActorId, $this->driver, $this->data->model, $this->data->effort);
        }
    }
}
