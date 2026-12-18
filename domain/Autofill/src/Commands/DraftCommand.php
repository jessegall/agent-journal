<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a draft.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class DraftCommand extends Command {}
