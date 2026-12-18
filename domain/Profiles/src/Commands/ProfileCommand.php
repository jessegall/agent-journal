<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a profile.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ProfileCommand extends Command {}
