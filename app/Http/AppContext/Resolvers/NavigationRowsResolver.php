<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationRow;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Enums\Icon;
use App\Http\AppContext\NavigationReader;
use App\Http\AppContext\NavigationRowData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The rows the domains make of their records for the side navigation, by the key of their source.
 *
 * @implements PageResolver<array<string, list<NavigationRowData>>>
 */
final readonly class NavigationRowsResolver implements PageResolver, SignalledResolver
{
    public function __construct(
        private NavigationReader $navigation,
        private CurrentActor $current,
        private ReloadSignalReader $signals,
        private UrlGenerator $urls,
    ) {}

    /**
     * The rows the viewer may see, of each source whose rows show.
     *
     * @return array<string, list<NavigationRowData>>
     */
    #[Override]
    public function resolve(): array
    {
        $rows = [];

        foreach ($this->navigation->shownRowSources() as $source) {
            $rows[$source->key()] = $this->rowsOf($source);
        }

        return $rows;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $sources = $this->navigation->shownRowSources();

        return $this->signals->signalsOf(
            ...array_map(static fn (NavigationRowSource $source): string => $source::class, $sources),
        );
    }

    /**
     * The first rows of the source, and the way to all of them when there are more.
     *
     * @param  NavigationRowSource  $source
     * @return list<NavigationRowData>
     */
    private function rowsOf(NavigationRowSource $source): array
    {
        $rows = $source->rowsFor($this->current->actor());
        $shown = array_map($this->dataOf(...), array_slice($rows, 0, NavigationRow::LIMIT));

        if (count($rows) > NavigationRow::LIMIT) {
            $shown[] = NavigationRowData::from([
                'label' => __('core.navigation.all_rows'),
                'icon' => Icon::Continue,
                'url' => $this->urls->route($source->listRoute(), absolute: false),
            ]);
        }

        return $shown;
    }

    /**
     * The row as the sidebar draws it.
     */
    private function dataOf(NavigationRow $row): NavigationRowData
    {
        return NavigationRowData::from([
            'label' => $row->label,
            'icon' => $row->icon,
            'url' => $this->urls->route($row->routeName, $row->parameters, absolute: false),
            'count' => $row->count,
        ]);
    }
}
