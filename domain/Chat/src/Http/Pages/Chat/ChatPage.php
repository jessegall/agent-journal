<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Http\Contracts\LivePageProps;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\ChatBesidePanel;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatBesidePanelResolver;
use Domain\Chat\Support\ChatWindowProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat: the chat window of the inbox its address names, kept current on the agents' activity.
 */
#[TypeScript]
final class ChatPage extends PageObject
{
    public const string COMPONENT = 'chat/Chat';

    public function __construct(
        #[Hidden, FromContainer(ChatWindowProp::class)]
        public readonly ChatWindowProp $window,
        #[Resolver(ChatBesidePanelResolver::class)]
        public readonly ChatBesidePanel|null $beside,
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
        ];
    }

    protected function tabTitle(): string
    {
        return 'Chat';
    }
}
