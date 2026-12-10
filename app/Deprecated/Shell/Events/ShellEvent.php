<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * Something happened to the shell: its rules, their proposals, evidence and command receipts.
 *
 * @deprecated
 */
interface ShellEvent extends Event {}
