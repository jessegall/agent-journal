<?php

declare(strict_types=1);

namespace App\Settings;

use App\Bus\Command;

/**
 * The base every command of the Settings domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class SettingCommand extends Command implements SettingEntity {}
