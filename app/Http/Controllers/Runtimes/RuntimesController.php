<?php

declare(strict_types=1);

namespace App\Http\Controllers\Runtimes;

use App\Http\View\Runtimes\RuntimesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Runtimes page, rendered from its page object.
 */
final readonly class RuntimesController
{
    public const string PAGE = 'web/Runtimes';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, RuntimesPage::from());
    }
}
