<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Integrations\Http\Pages\Integrations\IntegrationsPage;
use Inertia\Response;

/**
 * The Integrations page, rendered from its page object.
 *
 * @deprecated
 */
final readonly class IntegrationsController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(IntegrationsPage::class);
    }
}
