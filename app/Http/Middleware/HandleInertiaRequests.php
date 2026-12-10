<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use App\Http\AppContext\AppContextData;
use App\Http\AppContext\InstallationData;
use App\Http\AppContext\NavigationData;
use App\Http\AppContext\NavigationGroupData;
use App\Http\AppContext\NavigationItemData;
use App\Http\AppContext\ShellData;
use App\Http\AppContext\ViewerData;
use App\Http\Enums\Icon;
use App\Models\User;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Inertia\Middleware;

/**
 * Inertia's middleware for the journal's pages, rendered in the app view: every signed-in page receives the app context
 * beside its own props, the installation, the viewer, the shell's texts and the side navigation.
 */
final class HandleInertiaRequests extends Middleware
{
    /**
     * The group of the pages no domain groups.
     */
    private const string GROUP = 'journal';

    /**
     * The version the installation shows until installation is rebuilt.
     */
    private const string VERSION = '6';

    protected $rootView = 'app';

    public function __construct(
        private readonly UrlGenerator $urls,
        private readonly Guard $guard,
        private readonly DomainRegistry $domains,
        private readonly Router $router,
        #[Config('app.name')]
        private readonly string $installationName,
    ) {}

    /**
     * The props every page receives: the app context of the signed-in person, nothing more for a guest.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $this->guard->user();

        if (! $user instanceof User) {
            return parent::share($request);
        }

        $context = $this->contextOf($user, $request);

        return [...parent::share($request), ...$context->toArray()];
    }

    /**
     * The app context of the signed-in person on this request.
     */
    private function contextOf(User $user, Request $request): AppContextData
    {
        $host = $request->getHost();
        $installation = new InstallationData($this->installationName, self::VERSION, $host, false, true);
        $viewer = new ViewerData('owner', $user->getKey(), $user->name, false);
        $signOut = $this->urls->route('logout', absolute: false);

        $shell = ShellData::withSignOut($signOut);
        $navigation = $this->navigationOf($request);

        return new AppContextData(
            $installation,
            $viewer,
            $shell,
            $navigation,
            [],
            [],
            [],
            null,
        );
    }

    /**
     * The side navigation: what each registered domain puts in it, then the app's own pages, the one the request is on
     * marked current.
     */
    private function navigationOf(Request $request): NavigationData
    {
        $entries = [];

        foreach ($this->domains->domains() as $domain) {
            $entries = [...$entries, ...$domain->navigation()->entries];
        }

        $appPages = new NavigationItem('settings', 'Settings', Icon::Settings);
        $items = [];
        $groups = [new NavigationGroupData(self::GROUP, 'Journal')];

        foreach ([...$entries, $appPages] as $entry) {
            if ($entry instanceof NavigationGroup) {
                $groups[] = new NavigationGroupData($entry->key, $entry->label);
                $items = [...$items, ...$this->itemsOf($entry->items, $entry->key)];

                continue;
            }

            $items = [...$items, ...$this->itemsOf([$entry], self::GROUP)];
        }

        $current = $this->currentKeysOf($items, $request);

        return NavigationData::from(['items' => $items, 'groups' => $groups, 'current' => $current]);
    }

    /**
     * The sidebar's items of a domain's pages whose routes exist, in their group.
     *
     * @param  list<NavigationEntry>  $pages
     * @return list<NavigationItemData>
     */
    private function itemsOf(array $pages, string $group): array
    {
        $items = [];

        foreach ($pages as $page) {
            if (! $page instanceof NavigationItem || ! $this->router->has($page->routeName)) {
                continue;
            }

            $url = $this->urls->route($page->routeName, absolute: false);
            $children = $this->itemsOf($page->children, $group);
            $key = $page->routeName;
            $items[] = NavigationItemData::from([
                'key' => $key,
                'label' => $page->label,
                'children' => $children,
                'isAtBottom' => false,
                'isCounted' => false,
                'isInSidebar' => true,
                'icon' => $page->icon,
                'url' => $url,
                'group' => $group,
            ]);
        }

        return $items;
    }

    /**
     * The keys of the items the request's route is, children included.
     *
     * @param  list<NavigationItemData>  $items
     * @return list<string>
     */
    private function currentKeysOf(array $items, Request $request): array
    {
        $keys = [];

        foreach ($items as $item) {
            $childKeys = $this->currentKeysOf($item->children, $request);

            if ($childKeys !== [] || $request->routeIs($item->key)) {
                $keys = [...$keys, $item->key, ...$childKeys];
            }
        }

        return $keys;
    }
}
