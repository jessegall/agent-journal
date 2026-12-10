<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Settings domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class SettingCommand extends Command {}
