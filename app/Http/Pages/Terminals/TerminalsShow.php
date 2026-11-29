<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\NativePage;
use App\Terminals\Data\TerminalWindowData;

/**
 * An agent's terminal on its own page, read only, drawn whole by the terminal part with its header and controls.
 */
final readonly class TerminalsShow extends TerminalsPage
{
    public function of(TerminalWindowData $terminal): DeclaredLayoutData
    {
        return NativePage::of(
            'terminal',
            LayoutNativeData::build()->component('web/AgentTerminalPart')->props($terminal)->finish(),
        );
    }
}
