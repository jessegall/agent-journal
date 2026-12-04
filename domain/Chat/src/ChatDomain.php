<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Declarations\Loader;
use App\Mcp\Contracts\McpToolProvider;
use App\Messages\MessageSearchAccess;
use App\Projects\ConnectionsOwnerCheck;
use App\Search\Contracts\MessageSearch;
use App\Skills\Contracts\SkillProvider;
use App\Support\Exports;
use App\Support\SearchSource;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Http\Loaders\AgentPageLoader;
use Domain\Chat\Http\Loaders\AgentProjectsLoader;
use Domain\Chat\Http\Loaders\AgentTerminalLoader;
use Domain\Chat\Http\Loaders\ChatCandidatesLoader;
use Domain\Chat\Http\Loaders\ChatRowsLoader;
use Domain\Chat\Http\Loaders\FoldedChatsLoader;
use Domain\Chat\Http\Loaders\SubagentChatLoader;
use Domain\Chat\Http\Loaders\SubagentsLoader;
use Domain\Chat\Http\Loaders\TerminalOutputLoader;
use Domain\Chat\Policies\DockPlacementPolicy;
use Domain\Chat\Policies\MessagePinPolicy;
use Domain\Chat\Support\Skills\ChatSkill;
use Domain\Memory\MemoryDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Sequences\SequencesDomain;

final class ChatDomain extends Domain implements
    LoaderProvider,
    McpToolProvider,
    PolicyProvider,
    SkillProvider
{
    public function description(): string
    {
        return 'The conversation product: the chat window, composer, chosen agent and the sources docked in a conversation, built on Core messaging.';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [
            SequencesDomain::class,
            QuestionsDomain::class,
            MemoryDomain::class,
        ];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->events(DockChanged::class, ChatMessageChanged::class)
            ->commands(StartChatCommand::class)
            ->build();
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                MessagePinPolicy::class,
                [AccessType::Edit],
            ),
            new PolicyDefinition(
                DockPlacementPolicy::class,
                [AccessType::Edit],
            ),
        ];
    }

    public function loaders(): array
    {
        return [
            Loader::make('rows', ChatRowsLoader::class),
            Loader::make('candidates', ChatCandidatesLoader::class),
            Loader::make('agent-page', AgentPageLoader::class),
            Loader::make('folded-chats', FoldedChatsLoader::class),
            Loader::make('subagents', SubagentsLoader::class),
            Loader::make('subagent-chat', SubagentChatLoader::class),
            Loader::make('agent-projects', AgentProjectsLoader::class)->visibleWhen(ConnectionsOwnerCheck::class),
            Loader::make('agent-terminal', AgentTerminalLoader::class),
            Loader::make('terminal-output', TerminalOutputLoader::class),
        ];
    }

    public function skills(): array
    {
        return [ChatSkill::class];
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }

    /**
     * Chat messages, searched and opened under the message visibility scope.
     */
    public function searchables(): array
    {
        return [SearchSource::make('message', 'Messages', MessageSearchAccess::class, MessageSearch::class)];
    }
}
