<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Skills domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SkillCommand extends Command {}
