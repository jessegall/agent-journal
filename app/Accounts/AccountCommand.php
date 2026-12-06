<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Accounts domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class AccountCommand extends Command implements AccountEntity, CommandEntity {}
