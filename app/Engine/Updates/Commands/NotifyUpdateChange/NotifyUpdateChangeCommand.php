<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\NotifyUpdateChange;

use App\Engine\Bus\Command;

/**
 * Passes on that the host updater's update started, moved to another step or ended, so open pages read it again.
 *
 * @extends Command<null>
 */
final readonly class NotifyUpdateChangeCommand extends Command {}
