<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Scripts;

use App\Http\Contracts\LivePageProps;
use App\Http\LiveEvents;
use App\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Http\Pages\ChildPages\Data\PagePanelData;
use Domain\Chat\Http\Pages\Scripts\Resolvers\ScriptEditorChatResolver;
use Domain\Chat\Http\Support\AgentChoiceProps;
use Domain\Chat\Http\Support\ChatScrollProps;
use Inertia\OptionalProp;

final readonly class ScriptEditorChatPanel implements PagePanel
{
    public function __construct(
        private ScriptEditorChatResolver $editor,
        private LivePageProps $live,
        private ChatScrollProps $scroll,
        private AgentChoiceProps $choices,
    ) {}

    public static function descriptor(): PagePanelData
    {
        return PagePanelData::from([
            'key' => 'script-editor-chat',
            'label' => 'Chat',
            'component' => 'chat.script-editor-chat',
        ]);
    }

    public function properties(): array
    {
        $editor = new OptionalProp($this->editor->resolve(...));

        return [
            'scriptEditorChat' => $this->live->markOn($editor, LiveEvents::PAGE_CHANGES),
            'agentChoices' => $this->choices->choices(),
            'inboxScrollScopes' => $this->scroll->scopes(...),
            ...$this->scroll->properties(),
        ];
    }
}
