<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Scripts\ScriptTemplatePageRequest;
use App\Scripts\Models\ScriptTemplate;
use Illuminate\Container\Attributes\Scoped;

/**
 * The saved template a template's page is about; one that is gone is not found.
 *
 * @extends PageDataResolver<ScriptTemplatePageTargetData>
 */
#[Scoped]
final class ScriptTemplatePageTargetResolver extends PageDataResolver
{
    public function __construct(private readonly ScriptTemplatePageRequest $request) {}

    protected function resolveValue(): ScriptTemplatePageTargetData
    {
        $template = ScriptTemplate::query()->findOrFail($this->request->targetId());

        return ScriptTemplatePageTargetData::ofTemplate($template);
    }
}
