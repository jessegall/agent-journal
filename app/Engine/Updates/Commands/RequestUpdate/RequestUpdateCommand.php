<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUpdate;

use App\Engine\Bus\Command;

/**
 * Asks the host updater to install the newest version of the branch, and shows every open page that the update started.
 *
 * @extends Command<null>
 */
final readonly class RequestUpdateCommand extends Command {}
