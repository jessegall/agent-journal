<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Scripts\Data\ScriptTemplateChoices;
use App\Scripts\ScriptTemplates;
use Spatie\LaravelData\Lazy;

/**
 * @extends Resolver<Lazy>
 */
final class ScriptTemplateChoicesResolver extends Resolver
{
    public function __construct(
        private readonly ScriptTemplates $templates,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): Lazy
    {
        return Lazy::inertia($this->choices(...));
    }

    private function choices(): ScriptTemplateChoices
    {
        return $this->templates->choices($this->request->templateSearch(), $this->request->templatePage());
    }
}
