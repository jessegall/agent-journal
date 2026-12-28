<?php

declare(strict_types=1);

namespace Domain\Tags\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every change to the tags, which run one at a time.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class TagCommand extends Command {}
