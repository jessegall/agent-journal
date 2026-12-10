<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\Command;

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
