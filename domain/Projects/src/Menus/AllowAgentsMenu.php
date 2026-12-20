<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * The question whether agents on the journal's server may work in the folder on this machine.
 */
#[TerminalKey('allow-agents')]
#[Pregenerated('domain/Projects/resources/terminal/offline/allow-agents.json')]
final class AllowAgentsMenu extends FolderQuestionMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.allow_agents';
    }
}
