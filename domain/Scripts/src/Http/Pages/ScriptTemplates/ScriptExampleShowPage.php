<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Scripts\Http\Layouts\ScriptTemplates\ScriptTemplatesPageLayout;
use Domain\Scripts\Http\Requests\Scripts\ScriptExamplePageRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One built-in example beside the list of examples, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptExampleShowPage extends ScriptTemplatesPageLayout
{
    public const string ROUTE = 'scripts.example';

    #[DataResolver(ScriptExamplePageTargetDataResolver::class)]
    public ClosureLazy|ScriptTemplatePageTargetData $target;

    #[Hidden, FromContainer(ScriptExamplePageRequest::class)]
    public ScriptExamplePageRequest $exampleRequest;

    protected function selectedKey(): string
    {
        return $this->exampleRequest->targetId();
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/scripts/partials/ScriptTemplateReader');
    }
}
