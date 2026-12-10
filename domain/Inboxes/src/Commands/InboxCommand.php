<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an inbox or its members.
 */
abstract readonly class InboxCommand extends Command {}
