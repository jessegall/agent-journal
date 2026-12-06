<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\ShellEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened to the shell: its rules, their proposals, evidence and command receipts.
 */
interface ShellEvent extends Event, ShellEntity {}
