<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a link between records.
 */
abstract readonly class LinkCommand extends Command {}
