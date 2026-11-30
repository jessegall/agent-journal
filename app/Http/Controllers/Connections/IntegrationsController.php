<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\View\Integrations\IntegrationsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Integrations page, rendered from its page object.
 */
final readonly class IntegrationsController
{
    public const string PAGE = 'connections/Integrations';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, IntegrationsPage::from());
    }
}
