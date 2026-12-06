<?php

declare(strict_types=1);

namespace Domain\Reporting;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Reporting domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ReportingCommand extends Command implements CommandEntity, ReportingEntity {}
