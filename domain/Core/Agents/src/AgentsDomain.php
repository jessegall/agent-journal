<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Listeners\ReplyToNewMessage;
use Domain\Core\Agents\Listeners\UpdateActorName;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Mcp\Tools\StartAgentWaitTool;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\MessagesRootState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesDomain;

/**
 * The Agents domain: the named, numbered profiles of actors.
 */
final readonly class AgentsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            InboxesDomain::class,
        ];
    }

    public function api(): string
    {
        return AgentsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateAgentCommand::class,
            UpdateAgentCommand::class,
            DeleteAgentCommand::class,
            StartAgentWaitCommand::class,
            MoveAgentsToAccountCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateAgentTool::class,
            UpdateAgentTool::class,
            DeleteAgentTool::class,
            StartAgentWaitTool::class,
        ];
    }

    public function listeners(): array
    {
        return [
            MessageCreated::class => [
                ReplyToNewMessage::class,
            ],
            AccountEvent::class => [
                MoveAgentsWithoutAccount::class,
            ],
            AgentCreated::class => [
                UpdateActorName::class,
            ],
            AgentUpdated::class => [
                UpdateActorName::class,
            ],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'agent' => Agent::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new AgentSearch();
    }

    public function settings(): array
    {
        return [
            new SettingDeclaration(
                ShellLineState::TOOL_USES_BEFORE_CLASSIFYING,
                'Tool uses an agent may make before it classifies a shell command the journal could not',
                SettingType::Number,
                5,
            ),
        ];
    }

    public function states(): array
    {
        return [
            AgentsRootState::class,
            MessagesRootState::class,
            ShellLineState::class,
            WaitingState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'agents.index',
                'Agents',
                Icon::Agents,
            ),
            new NavigationItem(
                'accounts.index',
                'Accounts',
                Icon::Accounts,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
