<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Scripts\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Http\Support\ScriptEditorChat;
use Illuminate\Container\Attributes\Scoped;

/** @extends PageDataResolver<ScriptEditorChatData> */
#[Scoped]
final class ScriptEditorChatResolver extends PageDataResolver
{
    public function __construct(
        private readonly ScriptEditorChat $editor,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ScriptEditorChatData
    {
        return $this->editor->forProfile($this->request->profileKey());
    }
}
