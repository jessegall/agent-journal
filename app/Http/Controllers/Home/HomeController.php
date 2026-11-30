<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Http\View\Home\HomePage;
use App\Http\View\Home\HomeWindows;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Home: its page object, and its windows' props beside it.
 */
final readonly class HomeController
{
    public const string PAGE = 'web/Home';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(HomeWindows $windows): Response
    {
        return $this->inertia->render(self::PAGE, HomePage::from())->with($windows);
    }
}
