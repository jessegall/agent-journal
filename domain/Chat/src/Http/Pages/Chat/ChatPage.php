<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Http\Contracts\LivePageProps;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\AgentProjectsData;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Support\AgentProjectsReader;
use Domain\Chat\Support\ChatWindowProp;
use Inertia\ResponseFactory;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat: the chat window of the inbox its address names, kept current on the agents' activity, and the projects of
 * the agent whose project picker is open, read only when asked for.
 */
#[TypeScript]
final class ChatPage extends PageObject
{
    public const string COMPONENT = 'chat/Chat';

    public function __construct(
        #[Hidden, FromContainer(ChatWindowProp::class)]
        public readonly ChatWindowProp $window,
        #[Hidden, FromContainer(ConversationRequest::class)]
        public readonly ConversationRequest $request,
        #[Hidden, FromContainer(AgentProjectsReader::class)]
        public readonly AgentProjectsReader $agentProjects,
        #[Hidden, FromContainer(ResponseFactory::class)]
        public readonly ResponseFactory $inertia,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        return [
            'chat' => $this->window->live($live),
            'agentProjects' => $this->inertia->optional($this->projectsOfChosenAgent(...)),
        ];
    }

    protected function tabTitle(): string
    {
        return 'Chat';
    }

    private function projectsOfChosenAgent(): AgentProjectsData|null
    {
        $agentId = $this->request->projectAgent();

        if ($agentId === null) {
            return null;
        }

        return $this->agentProjects->read($agentId);
    }
}
