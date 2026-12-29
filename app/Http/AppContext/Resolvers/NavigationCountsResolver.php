<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\SignalledNavigationCountSource;
use App\Engine\Domains\NavigationCount;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Http\AppContext\NavigationCountData;
use App\Http\AppContext\NavigationReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use App\Http\Support\PageVisibilityReader;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The numbers behind the pages of the side navigation, by the name of each page's route.
 *
 * @implements PageResolver<array<string, NavigationCountData>>
 */
final readonly class NavigationCountsResolver implements PageResolver, SignalledResolver
{
    public function __construct(
        private NavigationReader $navigation,
        private CurrentActor $current,
        private ReloadSignalReader $signals,
        private PageVisibilityReader $visibility,
        private UrlGenerator $urls,
    ) {}

    /**
     * The numbers above 0 that each source gives for its own pages.
     *
     * @return array<string, NavigationCountData>
     */
    #[Override]
    public function resolve(): array
    {
        $counts = [];

        foreach ($this->navigation->shownCountSources() as $source) {
            $counts += $this->countsOf($source);
        }

        return array_filter($counts, $this->isInMenu(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $sources = $this->navigation->shownCountSources();

        $classes = array_map(static fn (NavigationCountSource $source): string => $source::class, $sources);

        $own = array_map(self::ownSignalsOf(...), $sources);

        return array_values(array_unique([
            DomainSwitchEvent::class,
            ...$this->signals->signalsOf(...$classes),
            ...array_merge([], ...$own),
            ...$this->visibility->reloadSignals(),
        ]));
    }

    /**
     * The event groups a source works out itself; none for one that only names them in its attribute.
     *
     * @param  NavigationCountSource  $source
     * @return list<class-string>
     */
    private static function ownSignalsOf(NavigationCountSource $source): array
    {
        if ($source instanceof SignalledNavigationCountSource) {
            return $source->reloadSignals();
        }

        return [];
    }

    /**
     * Whether the page of the route stands in the menu of the viewer.
     */
    private function isInMenu(string $routeName): bool
    {
        $address = $this->urls->route($routeName, absolute: false);

        return $this->visibility->showsInMenu($this->current->actor(), $address);
    }

    /**
     * What the sidebar shows of the source, only for the pages it names as its own.
     *
     * @param  NavigationCountSource  $source
     * @return array<string, NavigationCountData>
     */
    private function countsOf(NavigationCountSource $source): array
    {
        $given = array_intersect_key($source->countsFor($this->current->actor()), array_flip($source->routes()));
        $shown = array_filter($given, static fn (NavigationCount $count): bool => $count->count > 0);

        return array_map($this->dataOf(...), $shown);
    }

    /**
     * The number as the sidebar draws it.
     */
    private function dataOf(NavigationCount $count): NavigationCountData
    {
        return NavigationCountData::from([
            'count' => $count->count,
            'waitsOnViewer' => $count->waitsOnViewer,
            'hint' => $count->hint,
        ]);
    }
}
