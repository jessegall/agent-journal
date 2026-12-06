<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Scripts\ScriptTemplatePageRequest;
use App\Resolvers\Scripts\ScriptTemplateResolver;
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
        $template = ScriptTemplateResolver::oneById($this->request->targetId())->resolve();

        return ScriptTemplatePageTargetData::ofTemplate($template);
    }
}
