<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptTemplateChoice;
use Domain\Scripts\Data\ScriptTemplateChoiceList;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ScriptTemplateChoiceList>
 */
#[Scoped]
final class ScriptTemplateChoiceListDataResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 30;

    public function __construct(
        private readonly ScriptExampleLibrary $examples,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ScriptTemplateChoiceList
    {
        $search = $this->request->templateSearch();
        $query = ScriptTemplate::query()->matchingName($search)->byName();
        $page = $this->request->templatePage();

        $saved = $query->simplePaginate(self::PAGE_SIZE, ['id', 'name', 'description'], 'template_page', $page)
            ->appends(['template_search' => $search]);

        $examples = array_map(ScriptTemplateChoice::ofExample(...), $this->examples->all());
        $matching = array_filter($examples, fn (ScriptTemplateChoice $example) => $this->matches($example, $search));

        return ScriptTemplateChoiceList::from(['saved' => $saved, 'examples' => array_values($matching)]);
    }

    private function matches(ScriptTemplateChoice $choice, string $search): bool
    {
        $terms = mb_strtolower($search);

        return str_contains(mb_strtolower($choice->name), $terms)
            || str_contains(mb_strtolower($choice->description), $terms);
    }
}
