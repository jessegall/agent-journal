<?php

declare(strict_types=1);

namespace Domain\Automation\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an automation.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class AutomationCommand extends Command {}
