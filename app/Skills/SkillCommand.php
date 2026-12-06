<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Skills domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SkillCommand extends Command implements CommandEntity, SkillEntity {}
