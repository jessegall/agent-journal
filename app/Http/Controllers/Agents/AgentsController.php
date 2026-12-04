<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Http\Pages\Agents\AgentsPage;

/**
 * The Agents page, on its own address and with an agent read beside the list, rendered from its page object.
 */
final readonly class AgentsController
{
    public const string PAGE = AgentsPage::COMPONENT;

    public function __invoke(): AgentsPage
    {
        return AgentsPage::from();
    }
}
