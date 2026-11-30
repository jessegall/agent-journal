<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Web\Contracts\HomeDestination;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Home opens the page a domain makes the journal's front, the chat; with none, Home shows its own empty page.
 */
final readonly class HomeController
{
    public const string PAGE = 'web/Home';

    public function __construct(private ResponseFactory $inertia, private HomeDestination $destination) {}

    public function __invoke(): Response|RedirectResponse
    {
        $address = $this->destination->address();

        if ($address === null) {
            return $this->inertia->render(self::PAGE);
        }

        return redirect($address);
    }
}
