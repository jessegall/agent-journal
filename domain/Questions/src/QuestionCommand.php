<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Questions domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class QuestionCommand extends Command implements CommandEntity, QuestionEntity {}
