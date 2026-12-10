<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Shell domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ShellCommand extends Command {}
