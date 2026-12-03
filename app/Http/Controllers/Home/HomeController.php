<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Http\Contracts\HomeDestination;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Home opens the page a domain makes the journal's front; with none, Home shows its own empty page.
 */
final readonly class HomeController
{
    public const string PAGE = 'home/Index';

    public function __construct(private ResponseFactory $inertia, private HomeDestination $destination) {}

    public function __invoke(): Response|RedirectResponse
    {
        $address = $this->destination->address();

        if ($address === null) {
            return $this->inertia->render(self::PAGE, ['title' => 'Home']);
        }

        return redirect($address);
    }
}
