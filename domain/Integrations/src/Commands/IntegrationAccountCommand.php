<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an integration account.
 */
abstract readonly class IntegrationAccountCommand extends Command {}
