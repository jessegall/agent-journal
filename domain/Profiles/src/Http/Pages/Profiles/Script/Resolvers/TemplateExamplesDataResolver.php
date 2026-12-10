<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTemplateChoice;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<list<ScriptTemplateChoice>>
 */
#[Scoped]
final class TemplateExamplesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ScriptExampleLibrary $examples,
        private readonly ProfileScriptRequest $request,
    ) {}

    /**
     * @return list<ScriptTemplateChoice>
     */
    protected function resolveValue(): array
    {
        $needle = mb_strtolower($this->request->templateSearch());
        $choices = array_map(ScriptTemplateChoice::ofExample(...), $this->examples->all());

        return array_values(array_filter($choices, fn (ScriptTemplateChoice $choice) => $choice->matches($needle)));
    }
}
