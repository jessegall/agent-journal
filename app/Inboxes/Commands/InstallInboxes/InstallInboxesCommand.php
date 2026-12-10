<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Inboxes\InboxCommand;

/**
 * Installs the inboxes Core needs, once; a second run changes nothing.
 *
 * @extends InboxCommand<null>
 */
final readonly class InstallInboxesCommand extends InboxCommand
{
}
