<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Layouts;

use App\Enums\Icon;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginWayData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Support\PluginRowsReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The first step of adding a plugin: the ways to do it, one of them open, and the releases that wait for a review.
 */
abstract class PluginAddPageLayout extends PluginsPageLayout
{
    #[Hidden, FromContainer(PluginRowsReader::class)]
    public PluginRowsReader $rows;

    /**
     * The ways to add a plugin, with the one this page is about chosen.
     *
     * @var ClosureLazy|list<PluginWayData>
     */
    #[Computed]
    public ClosureLazy|array $ways {
        get => DataResolver::lazyReadOf(fn (): array => [
            $this->wayTo('plugins.add.included', __('plugins.sources.included'), Icon::Layers),
            $this->wayTo('plugins.add.git', __('plugins.sources.git'), Icon::Branch),
            $this->wayTo('plugins.add.folder', __('plugins.sources.folder'), Icon::Project),
            $this->wayTo('plugins.add.list', __('plugins.sources.list'), Icon::Lines),
        ]);
    }

    /**
     * The staged releases that wait for their review.
     *
     * @var LiveProp|list<PluginLineData>
     */
    #[Computed]
    public LiveProp|array $toReview {
        get => DataResolver::liveReadOf($this->rows->toReview(...), [PluginEvent::class]);
    }

    /**
     * Where a source is sent to be staged for its review.
     */
    #[Computed]
    public ClosureLazy|string $stageHref {
        get => Lazy::closure(fn (): string => route('plugins.releases.store'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('plugins.add.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('plugins.domain.title'), route('plugins.index'))];
    }

    /**
     * The name of the route this page opens at.
     */
    abstract protected function routeName(): string;

    /**
     * The way that opens at the route.
     */
    private function wayTo(string $route, string $label, Icon $icon): PluginWayData
    {
        return PluginWayData::from([
            'label' => $label,
            'icon' => $icon,
            'href' => route($route),
            'isChosen' => $route === $this->routeName(),
        ]);
    }
}
