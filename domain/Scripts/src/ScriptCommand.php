<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Scripts domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ScriptCommand extends Command {}
