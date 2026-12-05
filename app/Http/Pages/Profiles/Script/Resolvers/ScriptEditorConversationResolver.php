<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Profiles\Script\Contracts\ScriptEditorConversationContribution;
use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<Data|Optional>
 */
final class ScriptEditorConversationResolver extends Resolver
{
    public function __construct(
        private readonly ScriptEditorConversationContribution $editor,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): Data|Optional
    {
        if ($this->editor->panel() instanceof Optional) {
            return Optional::create();
        }

        return $this->editor->conversation($this->request->profileKey());
    }
}
