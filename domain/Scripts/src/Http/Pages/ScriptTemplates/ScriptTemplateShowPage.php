<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Scripts\Http\Layouts\ScriptTemplates\ScriptTemplatesPageLayout;
use Domain\Scripts\Http\Requests\Scripts\ScriptTemplatePageRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved template beside the list of templates, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTemplateShowPage extends ScriptTemplatesPageLayout
{
    public const string ROUTE = 'scripts.template';

    #[DataResolver(ScriptTemplatePageTargetDataResolver::class)]
    public ClosureLazy|ScriptTemplatePageTargetData $target;

    #[Hidden, FromContainer(ScriptTemplatePageRequest::class)]
    public ScriptTemplatePageRequest $templateRequest;

    protected function selectedKey(): string
    {
        return $this->templateRequest->targetId();
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/scripts/partials/ScriptTemplateReader');
    }
}
