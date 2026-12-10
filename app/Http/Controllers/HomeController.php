<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * The journal's home: the first page the registered domains put in the side navigation, or the settings without one.
 */
final readonly class HomeController
{
    private const string FALLBACK_ROUTE = 'settings';

    public function __construct(private DomainRegistry $domains, private Redirector $redirect) {}

    /**
     * Sends the visitor to the first page in the side navigation.
     */
    public function __invoke(): RedirectResponse
    {
        foreach ($this->domains->domains() as $domain) {
            foreach ($domain->navigation()->entries as $entry) {
                $item = $entry instanceof NavigationGroup ? ($entry->items[0] ?? null) : $entry;

                if ($item instanceof NavigationItem) {
                    return $this->redirect->route($item->routeName);
                }
            }
        }

        return $this->redirect->route(self::FALLBACK_ROUTE);
    }
}
