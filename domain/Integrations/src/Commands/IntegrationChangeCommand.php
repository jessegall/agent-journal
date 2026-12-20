<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands;

use App\Engine\Bus\Command;

/**
 * A command about a change an agent prepared.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class IntegrationChangeCommand extends Command {}
