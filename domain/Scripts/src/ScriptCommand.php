<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Scripts domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ScriptCommand extends Command implements CommandEntity, ScriptEntity {}
