<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Scripts\Http\Requests\Scripts\ScriptTemplatePageRequest;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The saved template a template's page is about; one that is gone is not found.
 *
 * @extends PageDataResolver<ScriptTemplatePageTargetData>
 *
 * @deprecated
 */
#[Scoped]
final class ScriptTemplatePageTargetDataResolver extends PageDataResolver
{
    public function __construct(private readonly ScriptTemplatePageRequest $request) {}

    protected function resolveValue(): ScriptTemplatePageTargetData
    {
        $template = ScriptTemplateResolver::one($this->request->targetId())->resolve();

        return ScriptTemplatePageTargetData::ofTemplate($template);
    }
}
