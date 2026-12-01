<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Access\Contracts\PolicyProvider;
use App\Access\Values\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Contracts\Events\EngineListenerProvider;
use App\Mcp\Contracts\McpToolProvider;
use App\Messages\MessageSearchAccess;
use App\Navigation\Contracts\LoaderProvider;
use App\Navigation\Declarations\Loader;
use App\Search\Contracts\MessageSearch;
use App\Skills\Contracts\SkillProvider;
use App\Support\Domain;
use App\Support\Exports;
use App\Support\SearchSource;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Http\Loaders\AgentLogLoader;
use Domain\Chat\Http\Loaders\AgentPageLoader;
use Domain\Chat\Http\Loaders\ChatCandidatesLoader;
use Domain\Chat\Http\Loaders\ChatRowsLoader;
use Domain\Chat\Http\Loaders\StartDriversLoader;
use Domain\Chat\Policies\DockPlacementPolicy;
use Domain\Chat\Policies\MessagePinPolicy;
use Domain\Chat\Support\Skills\ChatSkill;
use Domain\Questions\QuestionsDomain;
use Domain\Sequences\SequencesDomain;

final class ChatDomain extends Domain implements
    EngineListenerProvider,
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
        ];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->events(DockChanged::class, ChatMessageChanged::class)
            ->commands(StartChatCommand::class)
            ->build();
    }

    public function engineListeners(): array
    {
        return [];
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
            Loader::make('start-drivers', StartDriversLoader::class),
            Loader::make('agent-log', AgentLogLoader::class),
            Loader::make('agent-page', AgentPageLoader::class),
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
