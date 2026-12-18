<?php

declare(strict_types=1);

namespace Domain\Questions\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a question.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class QuestionCommand extends Command {}
