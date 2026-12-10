<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Accounts domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class AccountCommand extends Command {}
