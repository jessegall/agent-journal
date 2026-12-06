<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Scripts\Data\ScriptTemplateChoice;
use App\Scripts\Data\ScriptTemplateChoices;
use App\Scripts\Models\ScriptTemplate;
use App\Scripts\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ScriptTemplateChoices>
 */
#[Scoped]
final class ScriptTemplateChoicesResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 30;

    public function __construct(
        private readonly ScriptExampleLibrary $examples,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ScriptTemplateChoices
    {
        $search = $this->request->templateSearch();
        $query = ScriptTemplate::query()->matchingName($search)->byName();
        $page = $this->request->templatePage();
        $saved = $query->simplePaginate(self::PAGE_SIZE, ['id', 'name', 'description'], 'template_page', $page);
        $examples = array_map(ScriptTemplateChoice::ofExample(...), $this->examples->all());
        $matching = array_filter($examples, fn (ScriptTemplateChoice $example) => $this->matches($example, $search));

        return ScriptTemplateChoices::from([
            'saved' => $saved->items(),
            'examples' => array_values($matching),
            'page' => $saved->currentPage(),
            'hasMore' => $saved->hasMorePages(),
        ]);
    }

    private function matches(ScriptTemplateChoice $choice, string $search): bool
    {
        $terms = mb_strtolower($search);

        return str_contains(mb_strtolower($choice->name), $terms)
            || str_contains(mb_strtolower($choice->description), $terms);
    }
}
