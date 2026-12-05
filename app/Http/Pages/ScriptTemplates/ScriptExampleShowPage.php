<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Layouts\ScriptTemplates\ScriptTemplatesPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Requests\Scripts\ScriptExamplePageRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One built-in example beside the list of examples, at its own address.
 */
#[TypeScript]
final class ScriptExampleShowPage extends ScriptTemplatesPageLayout
{
    public const string ROUTE = 'scripts.example';

    #[Resolver(ScriptExamplePageTargetResolver::class)]
    public ClosureLazy|ScriptTemplatePageTargetData $target;

    #[Hidden, FromContainer(ScriptExamplePageRequest::class)]
    public ScriptExamplePageRequest $exampleRequest;

    protected function selectedKey(): string
    {
        return $this->exampleRequest->targetId();
    }

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/scripts/partials/ScriptTemplateReader');
    }
}
