<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a secret.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class SecretCommand extends Command {}
