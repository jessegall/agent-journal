<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts\Tasks;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Tasks\Http\Pages\Tasks\Data\TaskPageTargetData;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskPageTargetResolver;
use Domain\Tasks\Http\Requests\TaskRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one task beside the Tasks list: the task's header and facts, and the tab the page is, each tab a page
 * of its own at its own address.
 */
abstract class TaskShowPageLayout extends TasksPageLayout implements ChildPage, TabPageProvider
{
    use ProvidesChildPages;

    #[Resolver(TaskPageTargetResolver::class)]
    public ClosureLazy|TaskPageTargetData $target;

    #[Hidden, FromContainer(TaskRequest::class)]
    public TaskRequest $request;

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
     * The path of the component this tab draws below the tabs, from the Tasks domain's resources/js folder.
     */
    abstract protected static function tabComponentPath(): string;

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/tasks/partials/TaskShow');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->targetNumber();
    }
}
