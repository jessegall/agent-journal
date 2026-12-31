<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\PageVisibility;
use App\Engine\Domains\Contracts\ViewerPages;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\RoutedPage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Http\AppContext\NavigationReader;
use App\Http\Controllers\RenderPageController;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;

/**
 * Whether a viewer sees the page at an address, as every extension with a say in it answers. The request, the menus and
 * the search all ask here.
 */
#[Scoped]
final class PageVisibilityReader
{
    /**
     * The pages that stay for every user, so anyone can always reach their settings and the help.
     */
    private const array ALWAYS_SEEN = ['/help', '/settings', '/users'];

    /**
     * @var array<string, bool>
     */
    private array $answers = [];

    /**
     * @var array<string, bool>
     */
    private array $menuAnswers = [];

    /**
     * @var Option<list<PageVisibility>>
     */
    private Option $rules;

    /**
     * The pages of each viewer asked about, by their id.
     *
     * @var array<string, list<ViewerPages>>
     */
    private array $views = [];

    /**
     * @var Option<list<array{NavigationItem, list<NavigationItem>}>>
     */
    private Option $menuPages;

    public function __construct(
        private readonly Journal $journal,
        private readonly JournalOwners $owners,
        private readonly NavigationReader $navigation,
        private readonly Router $router,
        private readonly UrlGenerator $urls,
        private readonly ReloadSignalReader $signals,
    ) {
        $this->forget();
    }

    /**
     * Has every answer read anew, as at the start of a request and before an action that can change them.
     */
    public function forget(): void
    {
        $this->answers = [];
        $this->menuAnswers = [];
        $this->views = [];
        $this->rules = new None();
        $this->menuPages = new None();
    }

    /**
     * Whether the viewer sees what the address leads to; an owner sees everything.
     */
    public function seesAddress(Actor $viewer, string $address): bool
    {
        if ($this->isWithoutLimits($viewer)) {
            return true;
        }

        return $this->answers["{$viewer->actorId()} {$address}"] ??= $this->everyRuleAgrees(
            $viewer,
            $address,
            static fn (ViewerPages $view, RoutedPage $page): bool => $view->sees($page),
        );
    }

    /**
     * Whether what the address leads to stands in the menu of the viewer; an owner too misses what is kept out of it.
     */
    public function showsInMenu(Actor $viewer, string $address): bool
    {
        if ($this->rules() === []) {
            return true;
        }

        $isOwner = $this->owners->includes($viewer);

        return $this->menuAnswers["{$viewer->actorId()} {$address}"] ??= $this->everyRuleAgrees(
            $viewer,
            $address,
            static fn (ViewerPages $view, RoutedPage $page): bool => ($isOwner || $view->sees($page))
                && $view->showsInMenu($page),
        );
    }

    /**
     * The event groups after which the answers are others.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        $classes = array_map(static fn (PageVisibility $rule): string => $rule::class, $this->rules());

        return $this->signals->signalsOf(...$classes);
    }

    /**
     * Whether no extension has a say in what the viewer sees, as an owner sees everything.
     */
    private function isWithoutLimits(Actor $viewer): bool
    {
        return $this->rules() === [] || $this->owners->includes($viewer);
    }

    /**
     * Whether every extension agrees on the page of the address and on each page of the menu it stands under.
     *
     * @param  Actor  $viewer
     * @param  string  $address
     * @param  Closure(ViewerPages, RoutedPage): bool  $agrees
     * @return bool
     */
    private function everyRuleAgrees(Actor $viewer, string $address, Closure $agrees): bool
    {
        $pages = $this->limitedPagesOf($address);

        return array_all($this->viewsOf($viewer), self::agreesOnAll(?, $pages, $agrees));
    }

    /**
     * The page of the address and each page of the menu it stands under; none for one that stays for every user.
     *
     * @param  string  $address
     * @return list<RoutedPage>
     */
    private function limitedPagesOf(string $address): array
    {
        $sent = Request::create($address);
        $path = rtrim($sent->getPathInfo(), '/');

        if (array_any(self::ALWAYS_SEEN, static fn (string $kept): bool => self::isUnder($path, $kept))) {
            return [];
        }

        return [...$this->pagesAbove($path), ...$this->pageAt($sent)];
    }

    /**
     * What every extension says the viewer sees, read once.
     *
     * @param  Actor  $viewer
     * @return list<ViewerPages>
     */
    private function viewsOf(Actor $viewer): array
    {
        return $this->views[$viewer->actorId()] ??= array_map(
            static fn (PageVisibility $rule): ViewerPages => $rule->pagesFor($viewer),
            $this->rules(),
        );
    }

    /**
     * The page of the address; none when it leads to no page of the journal.
     *
     * @param  Request  $sent
     * @return list<RoutedPage>
     */
    private function pageAt(Request $sent): array
    {
        $found = array_find(
            $this->router->getRoutes()->get(Request::METHOD_GET),
            static fn (Route $route): bool => ! $route->isFallback && $route->matches($sent),
        );

        if ($found === null || ! array_key_exists(RenderPageController::PAGE, $found->defaults)) {
            return [];
        }

        // A copy, as the route itself may answer the page now.
        $route = (clone $found)->bind($sent);
        $parameters = array_filter([...$sent->query->all(), ...$route->originalParameters()], is_string(...));

        return [new RoutedPage((string) $route->getName(), $parameters)];
    }

    /**
     * The page of the menu the path stands under that is nearest to it, after those that one is under.
     *
     * @param  string  $path
     * @return list<RoutedPage>
     */
    private function pagesAbove(string $path): array
    {
        $best = [
            'length' => 0,
            'pages' => [],
        ];

        foreach ($this->menuPages() as [$item, $above]) {
            foreach ([$item->routeName, ...$item->tabRoutes] as $routeName) {
                $address = rtrim($this->urls->route($routeName, absolute: false), '/');

                if (self::isUnder($path, $address) && strlen($address) > $best['length']) {
                    $best = [
                        'length' => strlen($address),
                        'pages' => array_map(
                            static fn (NavigationItem $page): RoutedPage => new RoutedPage($page->routeName),
                            [...$above, $item],
                        ),
                    ];
                }
            }
        }

        return $best['pages'];
    }

    /**
     * Every page of the menu that has a route, each with the pages it stands under.
     *
     * @return list<array{NavigationItem, list<NavigationItem>}>
     */
    private function menuPages(): array
    {
        $pages = $this->menuPages->getOrCall($this->readMenuPages(...));

        $this->menuPages = new Some($pages);

        return $pages;
    }

    /**
     * The pages of the menu as the extensions arrange it.
     *
     * @return list<array{NavigationItem, list<NavigationItem>}>
     */
    private function readMenuPages(): array
    {
        $members = array_merge(...array_map(
            static fn (NavigationEntry $entry): array => $entry->members(),
            $this->navigation->read()->entries,
        ));

        return $this->withPagesUnder(array_values(array_filter(
            $members,
            static fn (object $member): bool => $member instanceof NavigationItem,
        )));
    }

    /**
     * The pages that have a route and those under them.
     *
     * @param  list<NavigationItem>  $items
     * @param  list<NavigationItem>  $above
     * @return list<array{NavigationItem, list<NavigationItem>}>
     */
    private function withPagesUnder(array $items, array $above = []): array
    {
        $pages = [];

        foreach ($items as $item) {
            if (! $this->router->has($item->routeName)) {
                continue;
            }

            $pages[] = [$item, $above];

            array_push($pages, ...$this->withPagesUnder($item->children, [...$above, $item]));
        }

        return $pages;
    }

    /**
     * The extensions with a say in what a user sees.
     *
     * @return list<PageVisibility>
     */
    private function rules(): array
    {
        $rules = $this->rules->getOrCall(
            fn (): array => $this->journal->extensions()->implementing(PageVisibility::class)->make(),
        );

        $this->rules = new Some($rules);

        return $rules;
    }

    /**
     * Whether the path is the address or lies below it.
     */
    private static function isUnder(string $path, string $address): bool
    {
        return Option::fromValue($address)->isDefined()
            && ($path === $address || str_starts_with($path, $address.'/'));
    }

    /**
     * Whether the view agrees on every one of the pages.
     *
     * @param  ViewerPages  $view
     * @param  list<RoutedPage>  $pages
     * @param  Closure(ViewerPages, RoutedPage): bool  $agrees
     * @return bool
     */
    private static function agreesOnAll(ViewerPages $view, array $pages, Closure $agrees): bool
    {
        return array_all($pages, static fn (RoutedPage $page): bool => $agrees($view, $page));
    }
}
