<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a repository import.
 */
abstract readonly class RepositoryImportCommand extends Command {}
