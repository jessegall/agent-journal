<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Profiles domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ProfileCommand extends Command {}
