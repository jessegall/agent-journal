<?php

declare(strict_types=1);

namespace Domain\Documents\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a document.
 */
abstract readonly class DocumentCommand extends Command {}
