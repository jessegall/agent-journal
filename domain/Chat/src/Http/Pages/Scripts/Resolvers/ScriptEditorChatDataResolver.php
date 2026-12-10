<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Scripts\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Http\Support\ScriptEditorChat;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ScriptEditorChatData>
 */
#[Scoped]
final class ScriptEditorChatDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ScriptEditorChat $editor,
        private readonly ChatScrollRequest $request,
    ) {}

    protected function resolveValue(): ScriptEditorChatData|null
    {
        $profile = $this->request->editorKey();

        if ($profile === null) {
            return null;
        }

        return $this->editor->forProfile($profile);
    }
}
