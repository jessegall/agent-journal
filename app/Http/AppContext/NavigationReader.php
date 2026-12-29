<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Contracts\NavigationRowAddition;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationRows;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the side navigation of the domains: the pages of each, then the rows of every source, as the extensions of the
 * navigation arrange them one after the other.
 */
#[Scoped]
final readonly class NavigationReader
{
    public function __construct(private DomainRegistry $domains, private Journal $journal) {}

    /**
     * The navigation as the last extension leaves it, arranged once for a request.
     */
    public function read(): Navigation
    {
        return once(fn (): Navigation => $this->arranged());
    }

    /**
     * The navigation once every extension arranged it.
     */
    private function arranged(): Navigation
    {
        $entries = [];

        foreach ($this->domains->domains() as $domain) {
            array_push($entries, ...$domain->navigation()->entries);
        }

        foreach ($this->rowSources() as $source) {
            $entries[] = new NavigationRows($source->key());
        }

        $navigation = Navigation::of(...$entries);

        foreach ($this->journal->extensions()->implementing(NavigationExtension::class)->make() as $extension) {
            $navigation = $extension->arrange($navigation);
        }

        return $navigation;
    }

    /**
     * The sources whose rows show in the sidebar.
     *
     * @return list<NavigationRowSource>
     */
    public function shownRowSources(): array
    {
        $sources = $this->rowSources();

        if ($sources === []) {
            return [];
        }

        $shown = array_filter($this->members(), self::areShownRows(...));
        $keys = array_column($shown, 'key');

        return array_values(array_filter(
            $sources,
            static fn (NavigationRowSource $source): bool => in_array($source->key(), $keys, true),
        ));
    }

    /**
     * What adds to the rows of the sources that show.
     *
     * @return list<NavigationRowAddition>
     */
    public function shownRowAdditions(): array
    {
        $keys = array_map(static fn (NavigationRowSource $source): string => $source->key(), $this->shownRowSources());

        if ($keys === []) {
            return [];
        }

        return array_values(array_filter(
            $this->journal->extensions()->implementing(NavigationRowAddition::class)->make(),
            static fn (NavigationRowAddition $addition): bool => in_array($addition->key(), $keys, true),
        ));
    }

    /**
     * The sources of numbers with a page that shows in the sidebar.
     *
     * @return list<NavigationCountSource>
     */
    public function shownCountSources(): array
    {
        $sources = $this->journal->extensions()->implementing(NavigationCountSource::class)->make();

        if ($sources === []) {
            return [];
        }

        $shown = $this->shownRoutesOf($this->members());

        return array_values(array_filter(
            $sources,
            static fn (NavigationCountSource $source): bool => array_intersect($source->routes(), $shown) !== [],
        ));
    }

    /**
     * The pages and rows of every entry.
     *
     * @return list<NavigationItem|NavigationRows>
     */
    private function members(): array
    {
        return array_merge(
            ...array_map(static fn (NavigationEntry $entry): array => $entry->members(), $this->read()->entries),
        );
    }

    /**
     * The routes of the pages that show in the sidebar, with those of the pages under them.
     *
     * @param  list<NavigationItem|NavigationRows>  $members
     * @return list<string>
     */
    private function shownRoutesOf(array $members): array
    {
        $routes = [];

        foreach ($members as $member) {
            if ($member instanceof NavigationItem && $member->isInSidebar) {
                array_push($routes, $member->routeName, ...$this->shownRoutesOf($member->children));
            }
        }

        return $routes;
    }

    /**
     * Every source of the domains that run.
     *
     * @return list<NavigationRowSource>
     */
    private function rowSources(): array
    {
        return $this->journal->extensions()->implementing(NavigationRowSource::class)->make();
    }

    /**
     * Whether the member stands for rows that show.
     */
    private static function areShownRows(NavigationItem|NavigationRows $member): bool
    {
        return $member instanceof NavigationRows && $member->isInSidebar;
    }
}
