<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Messages\MessageSearchAccess;
use App\Messages\Models\Message;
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
use Domain\Chat\Http\Loaders\ChatCandidatesLoader;
use Domain\Chat\Http\Loaders\ChatItemsLoader;
use Domain\Chat\Http\Loaders\EarlierOutputLoader;
use Domain\Chat\Http\Loaders\FoldedChatsLoader;
use Domain\Chat\Http\Loaders\LaterOutputLoader;
use Domain\Chat\Http\Loaders\SubagentChatLoader;
use Domain\Chat\Http\Loaders\SubagentsLoader;
use Domain\Chat\Http\Loaders\TerminalOutputLoader;
use Domain\Chat\Policies\DockEntryPolicy;
use Domain\Chat\Policies\MessagePinPolicy;
use Domain\Chat\Support\Menus\ChatMenuSubject;
use Domain\Chat\Support\Menus\ChatMenuSubjectResolver;
use Domain\Chat\Support\Menus\MessageCopyChoiceResolver;
use Domain\Chat\Support\Menus\MessageReactChoiceResolver;
use Domain\Chat\Support\Menus\MessageReplyChoiceResolver;
use Domain\Chat\Support\Skills\ChatSkill;
use Domain\Memory\MemoryDomain;
use Domain\Problems\ProblemsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Sequences\SequencesDomain;

final class ChatDomain extends Domain implements
    LoaderProvider,
    McpToolProvider,
    MenuProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider
{
    /**
     * The full key of a chat message's context menu.
     */
    public const string MESSAGE_MENU = 'chat.message';

    public function description(): string
    {
        return 'The conversation product: the chat window, composer, chosen agent and the sources docked in a conversation, built on Core messaging.';
    }

    /**
     * A chat message's context menu, which inbox members may open for Reply, React and Copy.
     */
    public function navigation(): array
    {
        return [NavigationItem::link('chats', 'Chats', 'chat.index', Icon::Speech, position: 5)];
    }

    public function menus(): array
    {
        return [
            Menu::record('message', 'Message actions', 'message')
                ->forSubject(Message::linkType(), ChatMenuSubject::class, ChatMenuSubjectResolver::class)
                ->admitInboxMembers()
                ->allowMemberItems(['chat.reply', 'chat.react', 'chat.copy']),
        ];
    }

    public function menuItems(): array
    {
        return [
            MenuItem::fromSubject('reply', 'Reply', self::MESSAGE_MENU, MessageReplyChoiceResolver::class)
                ->inGroup('work', 10),
            MenuItem::fromSubject('react', 'React', self::MESSAGE_MENU, MessageReactChoiceResolver::class)
                ->inGroup('work', 20),
            MenuItem::fromSubject('copy', 'Copy message', self::MESSAGE_MENU, MessageCopyChoiceResolver::class)
                ->inGroup('copy', 30),
        ];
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
            ProblemsDomain::class,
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
                DockEntryPolicy::class,
                [AccessType::Edit],
            ),
        ];
    }

    public function loaders(): array
    {
        return [
            Loader::make('rows', ChatItemsLoader::class),
            Loader::make('candidates', ChatCandidatesLoader::class),
            Loader::make('agent-page', AgentPageLoader::class),
            Loader::make('folded-chats', FoldedChatsLoader::class),
            Loader::make('subagents', SubagentsLoader::class),
            Loader::make('subagent-chat', SubagentChatLoader::class),
            Loader::make('agent-projects', AgentProjectsLoader::class)->visibleWhen(ConnectionsOwnerCheck::class),
            Loader::make('terminal-output', TerminalOutputLoader::class),
            Loader::make('earlier-output', EarlierOutputLoader::class),
            Loader::make('later-output', LaterOutputLoader::class),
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
    public function searchSources(): array
    {
        return [SearchSource::make('message', 'Messages', Icon::Speech, MessageSearchAccess::class, MessageSearch::class)];
    }
}
