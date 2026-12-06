<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Integrations domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class IntegrationCommand extends Command implements CommandEntity, IntegrationEntity {}
