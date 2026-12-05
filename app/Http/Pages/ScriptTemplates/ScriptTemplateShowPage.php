<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Layouts\ScriptTemplates\ScriptTemplatesPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved template beside the list of templates, at its own address.
 */
#[TypeScript]
final class ScriptTemplateShowPage extends ScriptTemplatesPageLayout
{
    public const string ROUTE = 'scripts.template';

    #[Resolver(ScriptTemplatePageTargetResolver::class)]
    public ScriptTemplatePageTargetData $target;

    protected function selectedKey(): string
    {
        return $this->target->key;
    }

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/scripts/partials/ScriptTemplateReader');
    }
}
