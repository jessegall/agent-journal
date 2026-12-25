<?php

declare(strict_types=1);

namespace Domain\Books\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a book, its chapters and its pages.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class BookCommand extends Command {}
