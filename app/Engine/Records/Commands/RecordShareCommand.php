<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on whose a record is and who else finds it.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class RecordShareCommand extends Command {}
