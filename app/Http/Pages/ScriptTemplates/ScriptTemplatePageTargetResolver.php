<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ScriptTemplatePageRequest;
use App\Scripts\Models\ScriptTemplate;

/**
 * The saved template a template's page is about; one that is gone is not found.
 *
 * @extends Resolver<ScriptTemplatePageTargetData>
 */
final class ScriptTemplatePageTargetResolver extends Resolver
{
    public function __construct(private readonly ScriptTemplatePageRequest $request) {}

    public function resolve(): ScriptTemplatePageTargetData
    {
        $template = ScriptTemplate::query()->findOrFail($this->request->targetId());

        return ScriptTemplatePageTargetData::ofTemplate($template);
    }
}
