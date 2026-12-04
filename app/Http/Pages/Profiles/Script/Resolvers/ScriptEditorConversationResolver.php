<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Profiles\Contracts\ScriptEditorConversationContribution;
use Inertia\OptionalProp;
use Inertia\ResponseFactory;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<OptionalProp|Optional>
 */
final class ScriptEditorConversationResolver extends Resolver
{
    public function __construct(
        private readonly ScriptEditorConversationContribution $editor,
        private readonly ResponseFactory $inertia,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): OptionalProp|Optional
    {
        if ($this->editor->panel() instanceof Optional) {
            return Optional::create();
        }

        return $this->inertia->optional(fn (): Data|Optional => $this->editor->conversation($this->request->profileKey()));
    }
}
