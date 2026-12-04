<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Http\Contracts\HomeDestination;
use App\Http\Pages\Home\HomePage;
use Illuminate\Http\RedirectResponse;

/**
 * Home opens the page a domain makes the journal's front; with none, Home shows its own empty page.
 */
final readonly class HomeController
{
    public const string PAGE = HomePage::COMPONENT;

    public function __construct(private HomeDestination $destination) {}

    public function __invoke(): HomePage|RedirectResponse
    {
        $address = $this->destination->address();

        if ($address === null) {
            return HomePage::from();
        }

        return redirect($address);
    }
}
