<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Http\Contracts\LiveValueMarker;
use App\Http\LiveEventList;
use App\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Http\Pages\ChildPages\Data\PagePanelData;
use Domain\Chat\Http\Pages\Scripts\Resolvers\ScriptEditorChatDataResolver;
use Inertia\OptionalProp;

final readonly class ScriptEditorChatPanel implements PagePanel
{
    public function __construct(
        private ScriptEditorChatDataResolver $editor,
        private LiveValueMarker $live,
        private ChatScrollSource $scroll,
        private AgentChoiceSource $choices,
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
            'scriptEditorChat' => $this->live->markOn($editor, LiveEventList::AGENT_ACTIVITY),
            'agentChoices' => $this->choices->choices(),
            'chatScrollScopes' => $this->scroll->scopes(...),
            ...$this->scroll->properties(),
        ];
    }
}
