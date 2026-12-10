<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\SavedTemplatesData;
use Domain\Scripts\Models\ScriptTemplate;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<SavedTemplatesData>
 */
#[Scoped]
final class SavedTemplatesDataResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 30;

    public function __construct(private readonly ProfileScriptRequest $request) {}

    protected function resolveValue(): SavedTemplatesData
    {
        $search = $this->request->templateSearch();
        $page = $this->request->templatePage();
        $saved = ScriptTemplate::query()->matchingName($search)->byName()
            ->simplePaginate(self::PAGE_SIZE, ['id', 'name', 'description'], 'template_page', $page)
            ->appends(['template_search' => $search]);

        return SavedTemplatesData::from(['search' => $search, 'saved' => $saved]);
    }
}
