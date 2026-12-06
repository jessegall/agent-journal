<?php

declare(strict_types=1);

namespace App\Installation;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Installation domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class InstallationCommand extends Command implements CommandEntity, InstallationEntity {}
