<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ScriptExamplePageRequest;
use App\Scripts\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The built-in example an example's page is about, read as a template; a key no example has is not found.
 *
 * @extends Resolver<ScriptTemplatePageTargetData>
 */
#[Scoped]
final class ScriptExamplePageTargetResolver extends Resolver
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
