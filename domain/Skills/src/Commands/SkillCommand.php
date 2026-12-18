<?php

declare(strict_types=1);

namespace Domain\Skills\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a skill.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class SkillCommand extends Command {}
