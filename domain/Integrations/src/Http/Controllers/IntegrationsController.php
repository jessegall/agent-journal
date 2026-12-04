<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Pages\Integrations\IntegrationsPage;

/**
 * The Integrations page, rendered from its page object.
 */
final readonly class IntegrationsController
{
    public const string PAGE = IntegrationsPage::COMPONENT;

    public function __invoke(): IntegrationsPage
    {
        return IntegrationsPage::from();
    }
}
