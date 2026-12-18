<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands;

use App\Engine\Bus\Command;

/**
 * A command about the publication of a project to a new repository.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class RepositoryPublicationCommand extends Command {}
