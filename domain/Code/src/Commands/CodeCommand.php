<?php

declare(strict_types=1);

namespace Domain\Code\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of the editor.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class CodeCommand extends Command {}
