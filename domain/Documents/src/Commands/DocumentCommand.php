<?php

declare(strict_types=1);

namespace Domain\Documents\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a document.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class DocumentCommand extends Command {}
