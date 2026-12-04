<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\ScriptTemplateChoice;
use App\Scripts\Data\ScriptTemplateChoices;
use App\Scripts\Models\ScriptTemplate;
use Illuminate\Support\Str;

final readonly class ScriptTemplates
{
    private const int PAGE_SIZE = 30;

    public function __construct(private ScriptExampleLibrary $examples) {}

    public function sourceFor(string $id): ScriptSource
    {
        if (Str::isUlid($id)) {
            $template = ScriptTemplate::query()->whereKey($id)->firstOr(
                ProfileDraftRefused::throwing()->templateMissing(),
            );

            return $template->script_source;
        }

        $example = $this->examples->findByKey($id) ?? throw ProfileDraftRefused::templateMissing();

        return ScriptSource::from(['text' => $example->source]);
    }

    public function choices(string $search, int $page): ScriptTemplateChoices
    {
        $query = ScriptTemplate::query()->matchingName($search)->byName();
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
