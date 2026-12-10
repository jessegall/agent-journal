<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Integrations domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class IntegrationCommand extends Command {}
