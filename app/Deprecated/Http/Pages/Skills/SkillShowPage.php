<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Skills;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Skills\SkillsPageLayout;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use App\Deprecated\Http\Pages\Skills\Resolvers\SkillPageTargetDataResolver;
use App\Deprecated\Http\Requests\Skills\SkillsRequest;
use App\Deprecated\Http\View\Skills\SkillPageTargetData;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill beside the Skills list, at its own address: where it is turned on or off and given to profiles as Access
 * or Mandatory.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillShowPage extends SkillsPageLayout
{
    public const string ROUTE = 'accounts.skill';

    #[DataResolver(SkillPageTargetDataResolver::class)]
    public ClosureLazy|SkillPageTargetData $target;

    #[Hidden, FromContainer(SkillsRequest::class)]
    public SkillsRequest $request;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/skills/partials/SkillReader');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->targetSkillKey();
    }
}
