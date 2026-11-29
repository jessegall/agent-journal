<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * The one-use steps that carry a Connect from the owner's tab to the callback origin and on to the provider.
 */
enum HandoffStep: string
{
    // The owner's tab sends the browser to the callback origin, which sets the attempt's cookie.
    case Handoff = 'handoff';
    // The callback origin sends the browser back to the owner's signed-in tab, which checks its session.
    case Challenge = 'challenge';
    // The owner's tab sends the browser on to the callback origin, which checks the cookie and opens the provider.
    case Continue = 'continue';
}
