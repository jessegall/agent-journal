<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\AppContext\Resolvers\NavigationDataResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * The journal's home: the first page of the side navigation, which is the settings when no domain has a page.
 */
final readonly class HomeController
{
    public function __construct(private NavigationDataResolver $navigation, private Redirector $redirect) {}

    /**
     * Sends the visitor to the first page in the side navigation.
     */
    public function __invoke(): RedirectResponse
    {
        $items = $this->navigation->resolve()->items;

        return $this->redirect->to($items[0]->url);
    }
}
