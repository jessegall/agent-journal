<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Scripts\Http\Requests\Scripts\ScriptExamplePageRequest;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The built-in example an example's page is about, read as a template; a key no example has is not found.
 *
 * @extends PageDataResolver<ScriptTemplatePageTargetData>
 *
 * @deprecated
 */
#[Scoped]
final class ScriptExamplePageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ScriptExamplePageRequest $request,
        private readonly ScriptExampleLibrary $examples,
    ) {}

    protected function resolveValue(): ScriptTemplatePageTargetData
    {
        $example = $this->examples->findByKey($this->request->targetId()) ?? throw new NotFoundHttpException();

        return ScriptTemplatePageTargetData::ofExample($example);
    }
}
