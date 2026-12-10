<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\Support;

use App\Bus\Contracts\CommandHandler;

/**
 * The base of every Integrations handler.
 *
 * @deprecated
 */
abstract readonly class IntegrationCommandHandler implements CommandHandler {}
