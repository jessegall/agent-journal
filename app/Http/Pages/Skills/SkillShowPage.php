<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills;

use App\Http\Layouts\Skills\SkillsPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\Skills\Resolvers\SkillPageTargetResolver;
use App\Http\View\Skills\SkillPageTargetData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill beside the Skills list, at its own address: where it is turned on or off and given to profiles as Access
 * or Mandatory.
 */
#[TypeScript]
final class SkillShowPage extends SkillsPageLayout
{
    public const string ROUTE = 'accounts.skill';

    #[Resolver(SkillPageTargetResolver::class)]
    public SkillPageTargetData $target;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/skills/partials/SkillReader');
    }

    protected function selectedKey(): string
    {
        return $this->target->skill->key;
    }
}
