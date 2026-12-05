<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts\Plans;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Plans\Http\Pages\Plans\Data\PlanPageTargetData;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanPageTargetResolver;
use Domain\Plans\Http\Requests\PlanRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one plan beside the Plans list: Share and the plan's tabs, each tab a page of its own at its own address.
 */
abstract class PlanShowPageLayout extends PlansPageLayout implements ChildPage, TabPageProvider
{
    use ProvidesChildPages;

    #[Resolver(PlanPageTargetResolver::class)]
    public ClosureLazy|PlanPageTargetData $target;

    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    /**
     * The key of the tab this page is.
     */
    #[Computed]
    public string $tab {
        get => $this->tab ??= static::key();
    }

    /**
     * The component drawn below the tabs.
     */
    #[Computed]
    public ClosureLazy|PageComponentData $tabComponent {
        get => Lazy::closure(fn () => $this->relativeComponent(static::tabComponentPath()));
    }

    /**
     * The path of the component this tab draws below the tabs, from the Plans domain's resources/js folder.
     */
    abstract protected static function tabComponentPath(): string;

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/plans/partials/PlanShow');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->targetNumber();
    }
}
