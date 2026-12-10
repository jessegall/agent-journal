<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Inboxes\InboxCommand;

/**
 * Installs the inboxes Core needs, once; a second run changes nothing.
 *
 * @extends InboxCommand<null>
 *
 * @deprecated
 */
final readonly class InstallInboxesCommand extends InboxCommand
{
}
