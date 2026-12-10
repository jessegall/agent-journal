<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every command handler of the Reporting domain.
 *
 * @deprecated
 */
abstract readonly class ReportingCommandHandler implements CommandHandler {}
