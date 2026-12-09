<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;

/**
 * Installs the inboxes Core needs, once; a second run changes nothing.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(InstallInboxesHandler::class)]
final readonly class InstallInboxesCommand extends InboxCommand {}
