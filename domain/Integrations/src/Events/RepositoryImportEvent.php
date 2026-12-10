<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a repository import.
 */
interface RepositoryImportEvent extends BusMessage {}
