<?php

declare(strict_types=1);

namespace App\Deprecated\Installation;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Installation domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class InstallationCommand extends Command {}
