<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationMark;
use App\Engine\Domains\NavigationRow;
use App\Engine\Domains\NavigationRowAdditions;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Enums\Icon;
use App\Http\AppContext\NavigationReader;
use App\Http\AppContext\NavigationRowData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use App\Http\Support\PageVisibilityReader;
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
        private PageVisibilityReader $visibility,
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
        $sources = [...$this->navigation->shownRowSources(), ...$this->navigation->shownRowAdditions()];

        $classes = array_map(get_class(...), $sources);

        return array_values(array_unique([
            DomainSwitchEvent::class,
            ...$this->signals->signalsOf(...$classes),
            ...$this->visibility->reloadSignals(),
        ]));
    }

    /**
     * The first rows of the source with what others add to them, and the way to all of them when there are more.
     *
     * @param  NavigationRowSource  $source
     * @return list<NavigationRowData>
     */
    private function rowsOf(NavigationRowSource $source): array
    {
        $viewer = $this->current->actor();
        $rows = [];
        $offset = 0;

        do {
            $batch = $source->rowsFor($viewer, $offset);
            $offset += count($batch);

            foreach ($batch as $row) {
                $url = $this->urls->route($row->routeName, $row->parameters, absolute: false);

                if ($this->visibility->showsInMenu($viewer, $url)) {
                    $rows[] = $row;
                }

                if (count($rows) > NavigationRow::LIMIT) {
                    break;
                }
            }
        } while (count($batch) === NavigationRow::LIMIT + 1 && count($rows) <= NavigationRow::LIMIT);

        $first = $source->withChildren($viewer, array_slice($rows, 0, NavigationRow::LIMIT));
        $added = $this->additionsTo($source->key(), $first)->appliedTo($first);
        $shown = $this->inMenu(array_map($this->dataOf(...), $added));

        if (count($rows) > NavigationRow::LIMIT) {
            $all = NavigationRowData::from([
                'label' => __('core.navigation.all_rows'),
                'icon' => Icon::Continue,
                'url' => $this->urls->route($source->listRoute(), absolute: false),
            ]);

            array_push($shown, ...$this->inMenu([$all]));
        }

        return $shown;
    }

    /**
     * Everything that is added to the rows of the source of the key.
     *
     * @param  string  $key
     * @param  list<NavigationRow>  $rows
     * @return NavigationRowAdditions
     */
    private function additionsTo(string $key, array $rows): NavigationRowAdditions
    {
        $viewer = $this->current->actor();
        $all = new NavigationRowAdditions();

        foreach ($this->navigation->shownRowAdditions() as $addition) {
            if ($addition->key() === $key) {
                $all = $all->and($addition->additionsFor($viewer, $rows));
            }
        }

        return $all;
    }

    /**
     * The rows whose pages stand in the menu of the viewer.
     *
     * @param  list<NavigationRowData>  $rows
     * @return list<NavigationRowData>
     */
    private function inMenu(array $rows): array
    {
        $viewer = $this->current->actor();

        return array_values(array_filter(
            $rows,
            fn (NavigationRowData $row): bool => $this->visibility->showsInMenu($viewer, $row->url),
        ));
    }

    /**
     * The row as the sidebar draws it; one with a mark and no words of its own says what the mark means.
     */
    private function dataOf(NavigationRow $row): NavigationRowData
    {
        return NavigationRowData::from([
            'label' => $row->label,
            'icon' => $row->icon,
            'url' => $this->urls->route($row->routeName, $row->parameters, absolute: false),
            'count' => $row->count->filter(static fn (int $count): bool => $count !== 0),
            'rows' => $this->inMenu(array_map($this->dataOf(...), $row->rows)),
            'mark' => $row->mark,
            'hint' => $row->hint->orElse($row->mark->map(self::wordsOf(...))),
        ]);
    }

    /**
     * What a mark means in words.
     */
    private static function wordsOf(NavigationMark $mark): string
    {
        return match ($mark) {
            NavigationMark::Running => __('core.navigation.mark_running'),
            NavigationMark::Queued => __('core.navigation.mark_queued'),
        };
    }
}
