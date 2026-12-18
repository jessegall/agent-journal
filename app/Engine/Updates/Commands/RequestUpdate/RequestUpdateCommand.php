<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUpdate;

use App\Engine\Bus\Command;

/**
 * Requests that the host updater install the newest version of the branch, and shows every open page that the update
 * started.
 *
 * @extends Command<null>
 */
final readonly class RequestUpdateCommand extends Command {}
