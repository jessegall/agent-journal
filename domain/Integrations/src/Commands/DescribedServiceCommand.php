<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a service its owner described.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class DescribedServiceCommand extends Command {}
