<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Reporting domain.
 */
abstract readonly class ReportingCommandHandler implements CommandHandler {}
